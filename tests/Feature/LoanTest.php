<?php

namespace Tests\Feature;

use App\Models\Loan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class LoanTest extends TestCase
{
    use RefreshDatabase;

    public function test_los_prestamos_atrasados_cuentan_para_el_limite(): void
    {
        $client = $this->createUser();
        $this->createLoan($client, Loan::ATRASADO);
        $this->createLoan($client, Loan::PRESTADO);
        $this->createLoan($client, Loan::SOLICITADO);
        $book = $this->createBook();

        Sanctum::actingAs($client);
        $this->postJson('/api/loans', ['book_id' => $book->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');

        $this->assertSame(1, $book->fresh()->available_copies);
    }

    public function test_los_prestamos_cerrados_no_cuentan_para_el_limite(): void
    {
        $client = $this->createUser();
        $this->createLoan($client, Loan::ATRASADO);
        $this->createLoan($client, Loan::ATRASADO);
        $this->createLoan($client, Loan::DEVUELTO);
        $this->createLoan($client, Loan::CANCELADO);
        $book = $this->createBook();

        Sanctum::actingAs($client);
        $this->postJson('/api/loans', ['book_id' => $book->id])->assertCreated();

        $this->assertSame(0, $book->fresh()->available_copies);
    }

    public function test_no_se_presta_un_libro_sin_ejemplares(): void
    {
        $book = $this->createBook();
        $book->update(['available_copies' => 0]);

        Sanctum::actingAs($this->createUser());
        $this->postJson('/api/loans', ['book_id' => $book->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('book_id');
    }

    public function test_si_el_registro_falla_a_medias_no_queda_un_prestamo_guardado(): void
    {
        $book = $this->createBook();
        Loan::created(fn () => throw new RuntimeException('Fallo simulado'));

        Sanctum::actingAs($this->createUser());
        $this->postJson('/api/loans', ['book_id' => $book->id])->assertServerError();

        $this->assertSame(0, Loan::count());
        $this->assertSame(1, $book->fresh()->available_copies);
    }
}
