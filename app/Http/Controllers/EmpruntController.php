<?php

namespace App\Http\Controllers;

use App\Models\Emprunt;
use App\Models\Livre;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmpruntController extends Controller
{
    public function index()
    {
        $emprunts = Emprunt::where('user_id', auth()->id())->paginate(10);

        return view('emprunts.index', compact('emprunts'));
    }

    public function create()
    {
        $users = User::query()->where('active', true)->orderBy('nom')->orderBy('prenom')->get();
        $livres = Livre::actifs()->where('statut', 'disponible')->orderBy('titre')->get();

        return view('admin.emprunts.create', compact('users', 'livres'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where('active', true)],
            'livre_id' => ['required', 'exists:livres,id'],
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::query()
                ->where('active', true)
                ->lockForUpdate()
                ->find($validated['user_id']);

            if (! $user) {
                throw ValidationException::withMessages([
                    'user_id' => 'The selected borrower account is not active.',
                ]);
            }

            $livre = Livre::actifs()->lockForUpdate()->find($validated['livre_id']);
            if (! $livre || $livre->statut !== 'disponible') {
                throw ValidationException::withMessages([
                    'livre_id' => 'The selected book is not available for borrowing.',
                ]);
            }

            if ($user->emprunts()->actifs()->count() >= 3) {
                throw ValidationException::withMessages([
                    'user_id' => 'This borrower already has the maximum of 3 active loans.',
                ]);
            }

            $dateEmprunt = now();

            Emprunt::create([
                'user_id' => $user->id,
                'livre_id' => $livre->id,
                'date_emprunt' => $dateEmprunt,
                'date_retour_prevue' => $dateEmprunt->copy()->addDays(14)->toDateString(),
            ]);

            $livre->update(['statut' => 'emprunté']);
        });

        return Redirect::route('admin.emprunts.index')->with('success', 'Loan created successfully.');
    }

    public function show(Emprunt $emprunt)
    {
        return view('emprunts.show', compact('emprunt'));
    }

    public function edit(Emprunt $emprunt)
    {
        return view('emprunts.edit', compact('emprunt'));
    }

    public function update(Request $request, Emprunt $emprunt)
    {
        return Redirect::back()->with('error', 'Loan records should not be updated directly.');
    }

    public function destroy(Emprunt $emprunt)
    {
        return Redirect::back()->with('error', 'Direct deletion of loan records is not allowed.');
    }

    public function returnBook(Emprunt $emprunt)
    {
        if ($emprunt->livre->statut !== 'emprunté') {
            return Redirect::back()->with('error', 'This book is not currently borrowed.');
        }

        $emprunt->livre->update(['statut' => 'disponible']);
        $emprunt->delete();

        return Redirect::back()->with('success', 'Book returned successfully!');
    }
}
