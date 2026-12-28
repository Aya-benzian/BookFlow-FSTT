<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategorieController extends Controller
{
    public function index()
    {
        $categories = Categorie::orderBy('nom')->get();

        return view('admin.categories.index', compact('categories'));
    }

    public function create()
    {
        return view('admin.categories.create');
    }

    public function store(Request $request)
    {
        $request->merge(['nom' => trim((string) $request->input('nom'))]);

        $data = $request->validate([
            'nom' => ['required', 'string', 'max:100', Rule::unique('categories', 'nom')],
        ], [
            'nom.unique' => 'Cette catégorie existe déjà.',
        ]);

        Categorie::create($data);

        return redirect()->route('admin.categories.index')->with('success', 'Catégorie ajoutée.');
    }

    public function edit(Categorie $categorie)
    {
        return view('admin.categories.edit', compact('categorie'));
    }

    public function update(Request $request, Categorie $categorie)
    {
        $request->merge(['nom' => trim((string) $request->input('nom'))]);

        $data = $request->validate([
            'nom' => ['required', 'string', 'max:100', Rule::unique('categories', 'nom')->ignore($categorie->id)],
        ], [
            'nom.unique' => 'Cette catégorie existe déjà.',
        ]);

        $categorie->update($data);

        return redirect()->route('admin.categories.index')->with('success', 'Catégorie modifiée.');
    }
}
