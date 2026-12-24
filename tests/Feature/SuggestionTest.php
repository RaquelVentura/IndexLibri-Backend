<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SuggestionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->createUser();
        Sanctum::actingAs($this->user);
    }

    private function booksIn(string $category, int $amount, int $available = 1): array
    {
        $id = Category::firstOrCreate(['name' => $category])->id;

        return array_map(fn (int $i) => Book::create([
            'category_id' => $id,
            'title' => "{$category} {$i}",
            'author' => 'Autor',
            'total_copies' => 1,
            'available_copies' => $available,
        ]), range(1, $amount));
    }

    public function test_sin_actividad_sugiere_al_azar_y_no_cambia_durante_el_dia(): void
    {
        $this->booksIn('Cuento', 10);

        $first = $this->getJson('/api/sugerencias')->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('personalized', false)
            ->json('data.*.id');

        $this->assertSame($first, $this->getJson('/api/sugerencias')->json('data.*.id'));
        $this->assertCount(4, array_unique($first));
    }

    public function test_prefiere_las_categorias_visitadas(): void
    {
        $this->booksIn('Cuento', 10);
        $poetry = $this->booksIn('Poesía', 5);

        $this->postJson("/api/categories/{$poetry[0]->category_id}/visita")->assertNoContent();
        $this->postJson("/api/categories/{$poetry[0]->category_id}/visita")->assertNoContent();

        $this->assertDatabaseHas('category_visits', ['user_id' => $this->user->id, 'visits' => 2]);
        $categories = $this->getJson('/api/sugerencias')
            ->assertJsonPath('personalized', true)
            ->json('data.*.category.name');
        $this->assertSame(['Poesía', 'Poesía', 'Poesía', 'Poesía'], $categories);
    }

    public function test_completa_al_azar_y_omite_los_prestados_y_agotados(): void
    {
        [$mine, $other] = $this->booksIn('Poesía', 2);
        $soldOut = $this->booksIn('Poesía', 1, 0)[0];
        $this->booksIn('Cuento', 6);
        Loan::create([
            'book_id' => $mine->id,
            'user_id' => $this->user->id,
            'loan_date' => now()->toDateString(),
            'due_date' => now()->addDays(14)->toDateString(),
            'status' => Loan::PRESTADO,
        ]);

        $ids = $this->getJson('/api/sugerencias')->assertJsonCount(4, 'data')->json('data.*.id');

        $this->assertSame($other->id, $ids[0]);
        $this->assertNotContains($mine->id, $ids);
        $this->assertNotContains($soldOut->id, $ids);
        $this->assertCount(4, array_unique($ids));
    }

    public function test_el_ingreso_muestra_libros_distintos_sin_iniciar_sesion(): void
    {
        $this->app['auth']->forgetGuards();
        $this->booksIn('Cuento', 30);

        $this->getJson('/api/sugerencias')->assertUnauthorized();
        $books = $this->getJson('/api/libros-de-bienvenida')->assertOk()->assertJsonCount(2, 'data')->json('data');
        $this->assertSame(['id', 'title', 'author', 'cover_url'], array_keys($books[0]));

        $seen = collect(range(1, 10))
            ->flatMap(fn () => $this->getJson('/api/libros-de-bienvenida')->json('data.*.id'));
        $this->assertGreaterThan(2, $seen->unique()->count());
    }

    public function test_las_visitas_de_otra_persona_no_cuentan(): void
    {
        $poetry = $this->booksIn('Poesía', 5);
        $this->postJson("/api/categories/{$poetry[0]->category_id}/visita");

        Sanctum::actingAs($this->createUser());
        $this->getJson('/api/sugerencias')->assertJsonPath('personalized', false);
    }

    public function test_las_categorias_traen_su_cantidad_y_filtran_los_libros(): void
    {
        $poetry = $this->booksIn('Poesía', 3);
        $this->booksIn('Cuento', 2);

        $this->getJson('/api/categories')
            ->assertJsonPath('0.books_count', 2)
            ->assertJsonPath('1.books_count', 3);
        $this->getJson("/api/books?category_id={$poetry[0]->category_id}&per_page=2")
            ->assertJsonPath('meta.total', 3)
            ->assertJsonCount(2, 'data');
        $this->getJson('/api/books?per_page=500')->assertUnprocessable();
    }

    public function test_un_cliente_filtra_solo_sus_prestamos(): void
    {
        $this->createLoan($this->user, Loan::DEVUELTO);
        $mine = $this->createLoan($this->user, Loan::SOLICITADO);
        $this->createLoan($this->createUser(), Loan::SOLICITADO);

        $this->assertSame([$mine->id], $this->getJson('/api/loans?status=solicitado,prestado,atrasado')->json('data.*.id'));
    }
}
