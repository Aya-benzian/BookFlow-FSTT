<?php

namespace Tests\Feature;

use App\Models\Categorie;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BookSearchTest extends TestCase
{
    use RefreshDatabase;

    private function book(array $attributes = []): void
    {
        DB::table('livres')->insert(array_merge([
            'titre' => 'Database Systems',
            'auteur' => 'Alice Example',
            'genre' => 'Informatique',
            'description' => 'Sample book for an isolated test database.',
            'statut' => 'disponible',
            'archived_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }

    private function signIn(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->create());
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('livres.index'))->assertRedirect(route('login'));
    }

    public function test_search_by_title(): void
    {
        $this->signIn();
        $this->book();
        $this->book(['titre' => 'Organic Chemistry', 'genre' => 'Chimie']);
        $this->get(route('livres.index', ['search' => 'Database']))
            ->assertOk()->assertSeeText('Database Systems')->assertDontSeeText('Organic Chemistry');
    }

    public function test_search_by_author(): void
    {
        $this->signIn();
        $this->book();
        $this->book(['titre' => 'Network Basics', 'auteur' => 'Bob Example']);
        $this->get(route('livres.index', ['search' => 'Bob']))
            ->assertOk()->assertSeeText('Network Basics')->assertDontSeeText('Database Systems');
    }

    public function test_category_filters_search_results(): void
    {
        $this->signIn();
        $this->book();
        $this->book(['titre' => 'Database Lab', 'genre' => 'Chimie']);
        $this->get(route('livres.index', ['search' => 'Database', 'genre' => 'Informatique']))
            ->assertOk()->assertSeeText('Database Systems')->assertDontSeeText('Database Lab');
    }

    public function test_category_can_be_used_without_search_text(): void
    {
        $this->signIn();
        $this->book();
        $this->book(['titre' => 'Organic Chemistry', 'genre' => 'Chimie']);
        $this->get(route('livres.index', ['genre' => 'Chimie']))
            ->assertOk()->assertSeeText('Organic Chemistry')->assertDontSeeText('Database Systems');
    }

    public function test_registered_and_legacy_categories_are_available(): void
    {
        $this->signIn();
        Categorie::create(['nom' => 'Mathematiques']);
        $this->book();
        $this->get(route('livres.index'))->assertOk()
            ->assertViewHas('categories', fn ($categories) =>
                $categories->contains('Mathematiques') && $categories->contains('Informatique')
            );
    }

    public function test_book_statuses_are_displayed(): void
    {
        $this->signIn();
        $this->book();
        $this->book(['titre' => 'Borrowed Book', 'statut' => 'emprunté']);
        $this->book(['titre' => 'Reserved Book', 'statut' => 'reservé']);
        $this->get(route('livres.index'))->assertOk()
            ->assertSeeText('Disponible')->assertSeeText('Emprunté')->assertSeeText('Reservé');
    }

    public function test_archived_books_are_excluded_even_when_author_matches(): void
    {
        $this->signIn();
        $this->book();
        $this->book(['titre' => 'Archived Book', 'archived_at' => now()]);
        $this->get(route('livres.index', ['search' => 'Alice']))
            ->assertOk()->assertSeeText('Database Systems')->assertDontSeeText('Archived Book');
    }

    public function test_empty_results(): void
    {
        $this->signIn();
        $this->book();
        $this->get(route('livres.index', ['search' => 'Nonexistent']))
            ->assertOk()->assertSeeText('No books found')->assertDontSeeText('Database Systems');
    }

    public function test_invalid_search_is_rejected(): void
    {
        $this->signIn();
        $this->from(route('livres.index'))
            ->get(route('livres.index', ['search' => str_repeat('a', 151)]))
            ->assertSessionHasErrors('search');
    }

    public function test_invalid_category_is_rejected(): void
    {
        $this->signIn();
        $this->from(route('livres.index'))
            ->get(route('livres.index', ['genre' => str_repeat('g', 256)]))
            ->assertSessionHasErrors('genre');
    }

    public function test_pagination_preserves_filters(): void
    {
        $this->signIn();
        for ($i = 1; $i <= 13; $i++) {
            $number = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $this->book(['titre' => 'Database '.$number]);
        }
        $params = ['search' => 'Database', 'genre' => 'Informatique'];
        $this->get(route('livres.index', $params))
            ->assertOk()
            ->assertViewHas('livres', fn ($books) => $books->currentPage() === 1 && $books->lastPage() === 2)
            ->assertDontSeeText('Database 13')
            ->assertSee('search=Database', false)->assertSee('genre=Informatique', false);
        $this->get(route('livres.index', $params + ['page' => 2]))
            ->assertOk()->assertSeeText('Database 13');
    }
}
