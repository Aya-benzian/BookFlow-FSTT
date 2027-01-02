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

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // BIB-15: personal history is read-only. BIB-11/BIB-12 own circulation.
        $validated = $request->validate([
            'status' => ['nullable', 'in:all,current,returned'],
        ]);
        $status = $validated['status'] ?? 'all';

        $query = Emprunt::query()
            ->where('user_id', $request->user()->getAuthIdentifier())
            ->with('livre')
            ->withCasts([
                'date_emprunt' => 'datetime',
                'date_retour_prevue' => 'date',
                'date_retour_effective' => 'date',
            ]);

        if ($status === 'current') {
            $query->whereNull('date_retour_effective');
        } elseif ($status === 'returned') {
            $query->whereNotNull('date_retour_effective');
        }

        // Do not exclude archived books: the history must retain their loans.
        $emprunts = $query->orderByDesc('date_emprunt')->orderByDesc('id')
            ->paginate(10)->withQueryString();

        return view('emprunts.index', compact('emprunts', 'status'));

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
        $returned = DB::transaction(function () use ($emprunt): bool {
            $lockedEmprunt = Emprunt::query()
                ->lockForUpdate()
                ->find($emprunt->id);

            if (! $lockedEmprunt || $lockedEmprunt->date_retour_effective !== null) {
                return false;
            }

            $livre = Livre::query()
                ->lockForUpdate()
                ->find($lockedEmprunt->livre_id);

            if (! $livre || $livre->statut !== 'emprunté') {
                return false;
            }

            $lockedEmprunt->forceFill([
                'date_retour_effective' => now()->toDateString(),
            ])->save();
            $livre->update(['statut' => 'disponible']);

            return true;
        });

        if (! $returned) {
            return Redirect::back()->with('error', 'This loan is already returned or its book is not currently borrowed.');
        }

        return Redirect::back()->with('success', 'Book returned successfully!');
    }
}
