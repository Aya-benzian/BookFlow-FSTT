<?php

namespace Tests\Feature;

use App\Models\Emprunt;
use App\Models\Livre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnregistrerEmpruntTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_record_a_loan_and_the_due_date_is_fourteen_days_later(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => 'admin']);
        $borrower = User::factory()->create();
        $book = Livre::factory()->create(['statut' => 'disponible']);
        $loanDate = now()->startOfSecond();

        $this->travelTo($loanDate);
        $this->actingAs($admin)
            ->post(route('admin.emprunts.store'), ['user_id' => $borrower->id, 'livre_id' => $book->id])
            ->assertRedirect(route('admin.emprunts.index'));

        $loan = Emprunt::sole();
        $this->assertSame($borrower->id, $loan->user_id);
        $this->assertSame($book->id, $loan->livre_id);
        $this->assertSame($loanDate->copy()->addDays(14)->toDateString(), $loan->date_retour_prevue->toDateString());
        $this->assertNull($loan->date_retour_effective);
        $this->assertSame('emprunté', $book->fresh()->statut);
    }

    public function test_non_admin_cannot_create_a_loan_through_either_loan_endpoint(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $borrower = User::factory()->create();
        $book = Livre::factory()->create(['statut' => 'disponible']);

        $this->actingAs($user)
            ->post('/emprunts', ['user_id' => $borrower->id, 'livre_id' => $book->id])
            ->assertForbidden();
        $this->post('/admin/emprunts', ['user_id' => $borrower->id, 'livre_id' => $book->id])
            ->assertForbidden();

        $this->assertDatabaseCount('emprunts', 0);
        $this->assertSame('disponible', $book->fresh()->statut);
    }

    public function test_inactive_borrower_cannot_receive_a_loan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $borrower = User::factory()->create(['active' => false]);
        $book = Livre::factory()->create(['statut' => 'disponible']);

        $this->actingAs($admin)
            ->post(route('admin.emprunts.store'), ['user_id' => $borrower->id, 'livre_id' => $book->id])
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('emprunts', 0);
        $this->assertSame('disponible', $book->fresh()->statut);
    }

    public function test_only_available_books_can_be_loaned(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $borrower = User::factory()->create();

        foreach (['emprunté', 'reservé'] as $status) {
            $book = Livre::factory()->create(['statut' => $status]);
            $this->actingAs($admin)
                ->post(route('admin.emprunts.store'), ['user_id' => $borrower->id, 'livre_id' => $book->id])
                ->assertSessionHasErrors('livre_id');
            $this->assertSame($status, $book->fresh()->statut);
        }

        $this->assertDatabaseCount('emprunts', 0);
    }

    public function test_borrower_cannot_have_more_than_three_active_loans(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $borrower = User::factory()->create();
        $books = Livre::factory()->count(4)->create(['statut' => 'emprunté']);
        $books[3]->update(['statut' => 'disponible']);

        foreach ($books->take(3) as $book) {
            Emprunt::create([
                'user_id' => $borrower->id,
                'livre_id' => $book->id,
                'date_emprunt' => now(),
                'date_retour_prevue' => now()->addDays(14),
            ]);
        }

        $this->actingAs($admin)
            ->post(route('admin.emprunts.store'), ['user_id' => $borrower->id, 'livre_id' => $books[3]->id])
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('emprunts', 3);
    }

    public function test_returned_loans_do_not_count_toward_the_three_active_loan_limit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $borrower = User::factory()->create();
        $books = Livre::factory()->count(4)->create(['statut' => 'emprunté']);

        foreach ($books->take(2) as $book) {
            Emprunt::create([
                'user_id' => $borrower->id,
                'livre_id' => $book->id,
                'date_emprunt' => now(),
                'date_retour_prevue' => now()->addDays(14),
            ]);
        }
        Emprunt::create([
            'user_id' => $borrower->id,
            'livre_id' => $books[2]->id,
            'date_emprunt' => now()->subDays(20),
            'date_retour_prevue' => now()->subDays(6),
            'date_retour_effective' => now()->subDays(2),
        ]);
        $books[3]->update(['statut' => 'disponible']);

        $this->actingAs($admin)
            ->post(route('admin.emprunts.store'), ['user_id' => $borrower->id, 'livre_id' => $books[3]->id])
            ->assertRedirect(route('admin.emprunts.index'));

        $this->assertSame(4, $borrower->emprunts()->count());
        $this->assertSame(3, $borrower->emprunts()->actifs()->count());
    }

    public function test_admin_form_only_offers_active_borrowers_and_available_books(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $activeBorrower = User::factory()->create(['active' => true]);
        $inactiveBorrower = User::factory()->create(['active' => false]);
        $availableBook = Livre::factory()->create(['statut' => 'disponible']);
        $unavailableBook = Livre::factory()->create(['statut' => 'emprunté']);

        $this->withoutVite()->actingAs($admin)->get(route('admin.emprunts.create'))
            ->assertOk()
            ->assertSee($activeBorrower->email)
            ->assertDontSee($inactiveBorrower->email)
            ->assertSee($availableBook->titre)
            ->assertDontSee($unavailableBook->titre);
    }
}
