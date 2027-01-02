<?php

namespace Tests\Feature;

use App\Models\Emprunt;
use App\Models\Livre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnregistrerRestitutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_return_an_active_loan_and_the_book_becomes_available(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => 'admin']);
        $emprunt = $this->activeLoan();
        $returnedOn = now()->toDateString();

        $this->actingAs($admin)
            ->post(route('emprunts.return', $emprunt))
            ->assertRedirect();

        $this->assertSame($returnedOn, $emprunt->fresh()->date_retour_effective->toDateString());
        $this->assertFalse(Emprunt::actifs()->whereKey($emprunt->id)->exists());
        $this->assertSame('disponible', $emprunt->livre->fresh()->statut);
        $this->assertDatabaseHas('emprunts', ['id' => $emprunt->id]);
    }

    public function test_return_preserves_loan_history_and_the_original_due_date_for_late_management(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $dueDate = now()->subDays(4)->toDateString();
        $emprunt = $this->activeLoan(['date_retour_prevue' => $dueDate]);

        $this->actingAs($admin)->post(route('emprunts.return', $emprunt));

        $returnedLoan = $emprunt->fresh();
        $this->assertSame($dueDate, $returnedLoan->date_retour_prevue->toDateString());
        $this->assertSame(now()->toDateString(), $returnedLoan->date_retour_effective->toDateString());
        $this->assertSame(1, Emprunt::query()->whereKey($emprunt->id)->count());
    }

    public function test_repeated_return_is_rejected_without_changing_the_original_return_date(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $emprunt = $this->activeLoan();

        $this->actingAs($admin)->post(route('emprunts.return', $emprunt))->assertRedirect();
        $firstReturnDate = $emprunt->fresh()->date_retour_effective->toDateString();
        $this->travel(1)->days();

        $this->post(route('emprunts.return', $emprunt))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame($firstReturnDate, $emprunt->fresh()->date_retour_effective->toDateString());
        $this->assertSame('disponible', $emprunt->livre->fresh()->statut);
    }

    public function test_nonexistent_loan_returns_not_found_without_modifying_existing_records(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $existing = $this->activeLoan();

        $this->actingAs($admin)
            ->post(route('emprunts.return', 999999))
            ->assertNotFound();

        $this->assertNull($existing->fresh()->date_retour_effective);
        $this->assertSame('emprunté', $existing->livre->fresh()->statut);
    }

    public function test_non_admin_cannot_register_a_return(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $emprunt = $this->activeLoan();

        $this->actingAs($user)
            ->post(route('emprunts.return', $emprunt))
            ->assertForbidden();

        $this->assertNull($emprunt->fresh()->date_retour_effective);
        $this->assertSame('emprunté', $emprunt->livre->fresh()->statut);
    }

    public function test_inconsistent_book_state_does_not_partially_return_the_loan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $emprunt = $this->activeLoan(['book_status' => 'disponible']);

        $this->actingAs($admin)
            ->post(route('emprunts.return', $emprunt))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNull($emprunt->fresh()->date_retour_effective);
        $this->assertSame('disponible', $emprunt->livre->fresh()->statut);
    }

    public function test_admin_interface_shows_loan_dates_and_hides_return_action_for_returned_loans(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => 'admin']);
        $active = $this->activeLoan();
        $returned = $this->activeLoan();
        $returned->update(['date_retour_effective' => now()->toDateString()]);
        $returned->livre->update(['statut' => 'disponible']);

        $this->actingAs($admin)
            ->get(route('admin.emprunts.index'))
            ->assertOk()
            ->assertSee($active->livre->titre)
            ->assertSee($active->user->nom)
            ->assertSee($active->user->prenom)
            ->assertSee($active->date_emprunt->format('Y-m-d'))
            ->assertSee($active->date_retour_prevue->format('d/m/Y'))
            ->assertSee('Enregistrer la restitution')
            ->assertSee('action="'.route('emprunts.return', $active).'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('Restitué le')
            ->assertDontSee('action="'.route('emprunts.return', $returned).'"', false)
            ->assertSee('Déjà restitué');
    }

    public function test_admin_can_create_a_loan_then_return_it_through_the_integrated_workflow(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => 'admin']);
        $borrower = User::factory()->create();
        $book = Livre::factory()->create(['statut' => 'disponible']);

        $this->actingAs($admin)
            ->post(route('admin.emprunts.store'), ['user_id' => $borrower->id, 'livre_id' => $book->id])
            ->assertRedirect(route('admin.emprunts.index'));

        $emprunt = Emprunt::sole();
        $this->post(route('emprunts.return', $emprunt))->assertRedirect();

        $this->assertNotNull($emprunt->fresh()->date_retour_effective);
        $this->assertSame('disponible', $book->fresh()->statut);

        $this->actingAs($borrower)
            ->get(route('emprunts.index'))
            ->assertOk()
            ->assertSee('data-loan-status="returned"', false)
            ->assertSee($emprunt->fresh()->date_retour_effective->format('d/m/Y'))
            ->assertDontSee('data-loan-status="current"', false);
    }

    /** @param array{date_retour_prevue?: string, book_status?: string} $overrides */
    private function activeLoan(array $overrides = []): Emprunt
    {
        $borrower = User::factory()->create();
        $book = Livre::factory()->create([
            'statut' => $overrides['book_status'] ?? 'emprunté',
        ]);

        return Emprunt::create([
            'user_id' => $borrower->id,
            'livre_id' => $book->id,
            'date_emprunt' => now()->subDays(7),
            'date_retour_prevue' => $overrides['date_retour_prevue'] ?? now()->addDays(7)->toDateString(),
        ]);
    }
}
