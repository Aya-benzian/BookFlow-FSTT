<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use App\Models\Livre;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;

class LivreController extends Controller
{
    public function index(Request $request)
    {
        // BIB-10: catalogue search is read-only; BIB-9 owns archival and inventory.
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'genre' => ['nullable', 'string', 'max:255'],
        ]);

        $search = trim($validated['search'] ?? '');
        $genre = trim($validated['genre'] ?? '');
        $query = Livre::actifs();

        // Include registered categories (BIB-8) and legacy genres already assigned
        // to active books. The current schema stores genre as text, not a foreign key.
        $categories = \App\Models\Categorie::query()->pluck('nom')
            ->concat((clone $query)->whereNotNull('genre')->where('genre', '<>', '')->distinct()->pluck('genre'))
            ->filter(fn ($name) => trim((string) $name) !== '')
            ->unique()->sort()->values();

        if ($search !== '') {
            $query->where(function ($books) use ($search) {
                $books->where('titre', 'like', '%'.$search.'%')
                    ->orWhere('auteur', 'like', '%'.$search.'%');
            });
        }

        if ($genre !== '') {
            $query->where('genre', $genre);
        }

        $livres = $query->orderBy('titre')->orderBy('id')
            ->paginate(12)->withQueryString();

        return view('livres.index', compact('livres', 'categories'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $categories = Categorie::orderBy('nom')->get();

        return view('livres.create', compact('categories'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'titre' => 'required|string|max:255',
            'auteur' => 'required|string|max:255',
            'categorie_id' => 'required|exists:categories,id',
            'description' => 'required|string',
            'statut' => 'required|in:disponible,emprunté,reservé',
            'nombre_exemplaires' => 'required|integer|min:1|max:50',
        ]);

        $data['genre'] = Categorie::findOrFail($data['categorie_id'])->nom;

        $livre = Livre::create($data);
        $livre->ajouterExemplaires((int) $data['nombre_exemplaires']);

        return Redirect::route('admin.livres.index')->with('success', 'Livre ajouté.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, Livre $livre)
    {
        abort_if($livre->estArchive() && ! $request->user()->isAdmin(), 404);

        return view('livres.show', compact('livre'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Livre $livre)
    {
        $categories = Categorie::orderBy('nom')->get();

        return view('livres.edit', compact('livre', 'categories'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Livre $livre)
    {
        $data = $request->validate([
            'titre' => 'required|string|max:255',
            'auteur' => 'required|string|max:255',
            'categorie_id' => 'required|exists:categories,id',
            'description' => 'required|string',
            'statut' => 'required|in:disponible,emprunté,reservé',
            'nouveaux_exemplaires' => 'nullable|integer|min:0|max:50',
        ]);

        $data['genre'] = Categorie::findOrFail($data['categorie_id'])->nom;

        $livre->update($data);
        $livre->ajouterExemplaires((int) ($data['nouveaux_exemplaires'] ?? 0));

        return Redirect::route('admin.livres.index')->with('success', 'Livre modifié.');
    }

    /**
     * Archive the book: it is hidden but its history is kept.
     */
    public function archive(Livre $livre)
    {
        if ($livre->emprunts()->exists() || $livre->reservations()->exists()) {
            return Redirect::route('admin.livres.index')->with('error', 'Impossible d’archiver un livre emprunté ou réservé.');
        }

        $livre->forceFill(['archived_at' => now()])->save();

        return Redirect::route('admin.livres.index')->with('success', 'Livre archivé.');
    }
}
