<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BorrowingHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(): User
    {
        $this->withoutVite();
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    private function loan(User $user, string $title, ?string $returnedOn = null, bool $archived = false): int
    {
        $book = [
            'titre' => $title,
            'auteur' => 'Test Author',
            'description' => 'Test data for BIB-15.',
            'statut' => 'disponible',
            'created_at' => now(),
            'updated_at' => now(),
        ];

        if (Schema::hasColumn('livres', 'genre')) {
            $book['genre'] = 'Informatique';
        }
        if (Schema::hasColumn('livres', 'categorie_id')) {
            $book['categorie_id'] = Categorie::firstOrCreate(['nom' => 'Informatique'])->getKey();
        }
        if (Schema::hasColumn('livres', 'archived_at')) {
            $book['archived_at'] = $archived ? now() : null;
        }

        $bookId = DB::table('livres')->insertGetId($book);

        return DB::table('emprunts')->insertGetId([
            'user_id' => $user->id,
            'livre_id' => $bookId,
            'date_emprunt' => '2026-12-01 10:00:00',
            'date_retour_prevue' => '2026-12-15',
            'date_retour_effective' => $returnedOn ? substr($returnedOn, 0, 10) : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('emprunts.index'))->assertRedirect(route('login'));
    }

    public function test_history_displays_current_and_returned_loans_with_dates(): void
    {
        $user = $this->signIn();
        $currentId = $this->loan($user, 'Current Algorithms');
        $returnedId = $this->loan($user, 'Returned Databases', '2026-12-10 12:00:00');

        $this->get(route('emprunts.index'))
            ->assertOk()
            ->assertSeeText('Current Algorithms')
            ->assertSeeText('Returned Databases')
            ->assertSeeText('01/12/2026')
            ->assertSeeText('15/12/2026')
            ->assertSeeText('10/12/2026')
            ->assertSee('data-loan-status="current"', false)
            ->assertSee('data-loan-status="returned"', false)
            ->assertSee(route('emprunts.return', $currentId))
            ->assertDontSee(route('emprunts.return', $returnedId));
    }

    public function test_history_is_private_to_the_authenticated_user(): void
    {
        $user = $this->signIn();
        $other = User::factory()->create();
        $this->loan($user, 'My Private Loan');
        $this->loan($other, 'Other Private Loan', '2026-12-10 12:00:00');

        $this->get(route('emprunts.index', ['user_id' => $other->id]))
            ->assertOk()
            ->assertSeeText('My Private Loan')
            ->assertDontSeeText('Other Private Loan');
    }

    public function test_current_filter_excludes_returned_loans(): void
    {
        $user = $this->signIn();
        $this->loan($user, 'Current Algorithms');
        $this->loan($user, 'Returned Databases', '2026-12-10 12:00:00');

        $this->get(route('emprunts.index', ['status' => 'current']))
            ->assertOk()
            ->assertSeeText('Current Algorithms')
            ->assertDontSeeText('Returned Databases');
    }

    public function test_returned_filter_excludes_current_loans(): void
    {
        $user = $this->signIn();
        $this->loan($user, 'Current Algorithms');
        $this->loan($user, 'Returned Databases', '2026-12-10 12:00:00');

        $this->get(route('emprunts.index', ['status' => 'returned']))
            ->assertOk()
            ->assertSeeText('Returned Databases')
            ->assertDontSeeText('Current Algorithms');
    }

    public function test_empty_history_is_explained(): void
    {
        $this->signIn();
        $this->get(route('emprunts.index'))
            ->assertOk()->assertSeeText('No loan history found');
    }

    public function test_returned_loan_of_an_archived_book_remains_in_history(): void
    {
        $user = $this->signIn();
        $this->loan($user, 'Archived History Book', '2026-12-10 12:00:00', true);

        $this->get(route('emprunts.index'))
            ->assertOk()->assertSeeText('Archived History Book');
    }

    public function test_legacy_return_dates_are_copied_to_the_canonical_field(): void
    {
        $user = $this->signIn();
        $loanId = $this->loan($user, 'Legacy Returned Book');
        DB::table('emprunts')->where('id', $loanId)->update([
            'returned_at' => '2026-12-10 12:00:00',
        ]);

        $migration = require database_path('migrations/2027_01_02_000000_copy_returned_at_to_date_retour_effective.php');
        $migration->up();

        $this->assertSame('2026-12-10', DB::table('emprunts')->where('id', $loanId)->value('date_retour_effective'));
    }

    public function test_unknown_filter_is_rejected(): void
    {
        $this->signIn();

        $this->from(route('emprunts.index'))
            ->get(route('emprunts.index', ['status' => 'unknown']))
            ->assertRedirect(route('emprunts.index'))
            ->assertSessionHasErrors('status');
    }

    public function test_pagination_keeps_the_filter(): void
    {
        $user = $this->signIn();
        for ($i = 1; $i <= 11; $i++) {
            $this->loan($user, 'Returned item '.$i, '2026-12-10 12:00:00');
        }

        $this->get(route('emprunts.index', ['status' => 'returned']))
            ->assertOk()
            ->assertViewHas('emprunts', fn ($p) => $p->total() === 11 && $p->count() === 10)
            ->assertSee('status=returned', false);

        $this->get(route('emprunts.index', ['status' => 'returned', 'page' => 2]))
            ->assertOk()
            ->assertViewHas('emprunts', fn ($p) => $p->count() === 1);
    }
}
