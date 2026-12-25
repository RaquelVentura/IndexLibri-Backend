<?php

namespace Tests\Feature;

use App\Models\Loan;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookConditionTest extends TestCase
{
    use RefreshDatabase;

    public function test_al_aprobar_se_anota_como_sale_el_libro(): void
    {
        $loan = $this->createLoan($this->createUser(), Loan::SOLICITADO);
        Sanctum::actingAs($this->createUser(Role::ENCARGADO));

        $this->postJson("/api/loans/{$loan->id}/aprobar")->assertJsonValidationErrors('condition');
        $this->assertSame(Loan::SOLICITADO, $loan->fresh()->status);

        $this->postJson("/api/loans/{$loan->id}/aprobar", ['condition' => 'rayado', 'condition_notes' => 'Página 12'])
            ->assertOk()
            ->assertJsonPath('data.condition_out', 'rayado')
            ->assertJsonPath('data.condition_out_notes', 'Página 12');
    }

    public function test_el_personal_anota_el_estado_al_registrar_y_el_lector_no(): void
    {
        $client = $this->createUser();
        $book = $this->createBook(2);

        Sanctum::actingAs($this->createUser(Role::ENCARGADO));
        $this->postJson('/api/loans', ['book_id' => $book->id, 'user_id' => $client->id])
            ->assertJsonValidationErrors('condition');
        $this->postJson('/api/loans', ['book_id' => $book->id, 'user_id' => $client->id, 'condition' => 'bueno'])
            ->assertCreated()
            ->assertJsonPath('data.condition_out', 'bueno');

        Sanctum::actingAs($client);
        $this->postJson('/api/loans', ['book_id' => $book->id, 'condition' => 'roto'])
            ->assertCreated()
            ->assertJsonMissingPath('data.condition_out');
        $this->assertNull(Loan::latest('id')->first()->condition_out);
    }

    public function test_al_devolver_se_anota_como_vuelve_y_queda_en_el_historial(): void
    {
        $client = $this->createUser();
        $loan = $this->createLoan($client, Loan::ATRASADO);
        $loan->book->update(['available_copies' => 0]);
        Sanctum::actingAs($this->createUser(Role::ENCARGADO));

        $this->postJson("/api/loans/{$loan->id}/devolver", ['condition' => 'roto'])->assertJsonValidationErrors('damaged');
        $this->postJson("/api/loans/{$loan->id}/devolver", [
            'condition' => 'roto', 'condition_notes' => 'Sin tapa', 'damaged' => true,
        ])->assertOk()->assertJsonPath('data.status', Loan::DEVUELTO);

        $this->assertSame(1, $loan->book->fresh()->available_copies);
        $this->getJson("/api/books/{$loan->book_id}/ultimo-estado")
            ->assertExactJson(['condition' => 'roto', 'condition_notes' => 'Sin tapa']);
        $this->getJson("/api/clientes/{$client->id}/historial")
            ->assertOk()
            ->assertJson(['damaged' => 1, 'returned_well' => 0, 'late' => 1])
            ->assertJsonPath('damaged_loans.0.condition_in_notes', 'Sin tapa');
    }

    public function test_los_prestamos_sin_revisar_no_cuentan_a_favor_ni_en_contra(): void
    {
        $client = $this->createUser();
        $this->createLoan($client, Loan::DEVUELTO)->update(['return_date' => now()->subDays(20)]);
        $this->createLoan($client, Loan::DEVUELTO)->update(['return_date' => now()->subDays(20), 'condition_in' => 'bueno']);
        $this->createLoan($client, Loan::SOLICITADO);
        $this->createLoan($client, Loan::CANCELADO);
        Sanctum::actingAs($this->createUser(Role::ENCARGADO));

        $this->getJson("/api/clientes/{$client->id}/historial")
            ->assertJson(['damaged' => 0, 'returned_well' => 1, 'late' => 0]);
    }

    public function test_no_se_presta_a_quien_esta_marcado_hasta_quitar_la_marca(): void
    {
        $client = $this->createUser();
        $pending = $this->createLoan($client, Loan::SOLICITADO);
        $book = $this->createBook();
        $staff = $this->createUser(Role::ENCARGADO);
        $url = "/api/clientes/{$client->id}/historial";

        Sanctum::actingAs($staff);
        $this->putJson($url, ['notes' => null, 'lending_block_reason' => 'Rompió dos libros'])->assertOk();
        $this->postJson('/api/loans', ['book_id' => $book->id, 'user_id' => $client->id, 'condition' => 'bueno'])
            ->assertJsonValidationErrors('user_id');
        $this->postJson("/api/loans/{$pending->id}/aprobar", ['condition' => 'bueno'])->assertJsonValidationErrors('user_id');

        Sanctum::actingAs($client);
        $response = $this->postJson('/api/loans', ['book_id' => $book->id])->assertJsonValidationErrors('user_id');
        $this->assertStringNotContainsString('Rompió', $response->getContent());
        $this->assertSame(1, $book->fresh()->available_copies);

        Sanctum::actingAs($staff);
        $this->putJson($url, ['notes' => null, 'lending_block_reason' => ''])->assertOk();
        $this->postJson("/api/loans/{$pending->id}/aprobar", ['condition' => 'bueno'])->assertOk();
    }

    public function test_el_lector_no_ve_ni_cambia_su_historial(): void
    {
        $client = $this->createUser();
        $client->update(['notes' => 'Nota privada', 'lending_block_reason' => 'Motivo privado']);
        $this->createLoan($client, Loan::DEVUELTO)->update(['damaged' => true, 'condition_in' => 'roto']);
        $url = "/api/clientes/{$client->id}/historial";

        Sanctum::actingAs($client);
        $this->getJson($url)->assertForbidden();
        $this->putJson($url, ['notes' => null, 'lending_block_reason' => null])->assertForbidden();
        $this->getJson('/api/me')->assertOk()->assertDontSee('privad')->assertJsonMissingPath('data.lending_blocked');
        $this->getJson('/api/loans')->assertOk()->assertJsonMissingPath('data.0.damaged');
    }
}
