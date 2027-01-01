<?php

namespace Tests\Feature;

use App\Models\Emprunt;
use App\Models\Livre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmpruntsEnRetardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_sees_only_active_overdue_loans_oldest_first(): void
    {
        $this->withoutVite()->travelTo(now()->setDate(2027, 1, 1)->startOfDay());
        $admin = User::factory()->create(['role' => 'admin']);
        $borrower = User::factory()->create(['nom' => 'Benali', 'prenom' => 'Sara']);

        $oldest = $this->loan($borrower, 'Livre ancien', '2026-12-20');
        $newer = $this->loan($borrower, 'Livre récent', '2026-12-31');
        $this->loan($borrower, 'Échéance aujourd’hui', '2027-01-01');
        $this->loan($borrower, 'Échéance future', '2027-01-02');
        $this->loan($borrower, 'Emprunt rendu en retard', '2026-12-10', '2026-12-30');

        $response = $this->actingAs($admin)->get(route('admin.emprunts.retards'));

        $response->assertOk()
            ->assertSeeText('Emprunts en retard')
            ->assertSeeText('Benali Sara')
            ->assertSeeText('Livre ancien')
            ->assertSeeText('20/12/2026')
            ->assertSeeText('Livre récent')
            ->assertSeeText('31/12/2026')
            ->assertSeeText('En retard')
            ->assertDontSeeText('Échéance aujourd’hui')
            ->assertDontSeeText('Échéance future')
            ->assertDontSeeText('Emprunt rendu en retard');

        $this->assertLessThan(
            strpos($response->getContent(), 'Livre récent'),
            strpos($response->getContent(), 'Livre ancien'),
            'Les emprunts en retard doivent être triés du plus ancien au plus récent.'
        );
        $this->assertNotNull($oldest->fresh());
        $this->assertNotNull($newer->fresh());
    }

    public function test_admin_sees_an_empty_state_when_there_are_no_overdue_loans(): void
    {
        $this->withoutVite();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.emprunts.retards'))
            ->assertOk()
            ->assertSeeText('Aucun emprunt en retard.');
    }

    public function test_overdue_counter_uses_active_loans_and_excludes_due_today(): void
    {
        $this->withoutVite()->travelTo(now()->setDate(2027, 1, 1)->startOfDay());
        $admin = User::factory()->create(['role' => 'admin']);
        $borrower = User::factory()->create();

        $this->loan($borrower, 'Retard actif', '2026-12-31');
        $this->loan($borrower, 'Retard rendu', '2026-12-20', '2026-12-30');
        $this->loan($borrower, 'Dû aujourd’hui', '2027-01-01');

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('overdueEmpruntsCount', 1);
    }

    public function test_only_admins_can_access_the_overdue_page_and_see_its_navigation_link(): void
    {
        $this->withoutVite();
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get(route('admin.emprunts.retards'))->assertForbidden();
        $this->get(route('livres.index'))->assertOk()->assertDontSeeText('Retards');

        $admin = User::factory()->create(['role' => 'admin']);
        $response = $this->actingAs($admin)->get(route('admin.emprunts.retards'));
        $response->assertOk()->assertSeeText('Retards');
        $this->assertSame(2, substr_count($response->getContent(), 'Retards'));
    }

    private function loan(User $borrower, string $title, string $dueDate, ?string $returnedDate = null): Emprunt
    {
        $book = Livre::factory()->create(['titre' => $title, 'statut' => 'emprunté']);

        return Emprunt::create([
            'user_id' => $borrower->id,
            'livre_id' => $book->id,
            'date_emprunt' => '2026-12-01 09:00:00',
            'date_retour_prevue' => $dueDate,
            'date_retour_effective' => $returnedDate,
        ]);
    }
}
