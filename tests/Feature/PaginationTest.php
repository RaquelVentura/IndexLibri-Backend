<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Loan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PaginationTest extends TestCase
{
    use RefreshDatabase;

    public static function listados(): array
    {
        return [
            'libros' => ['books', Book::class, ['publisher' => 'Otra']],
            'préstamos' => ['loans', Loan::class, ['return_date' => '2026-01-01']],
            'usuarios' => ['users', User::class, ['phone' => '7000-0000']],
        ];
    }

    #[DataProvider('listados')]
    public function test_recorrer_las_paginas_muestra_cada_registro_una_vez(string $list, string $model, array $change): void
    {
        $this->travelTo(now()->startOfSecond());
        $admin = $this->createUser(Role::ADMINISTRADOR);

        // Títulos, nombres y fechas iguales: el orden debe resolver los empates
        for ($i = 0; $i < 40; $i++) {
            $this->createLoan($this->createUser(), Loan::PRESTADO);
        }

        Sanctum::actingAs($admin);
        $ids = [];
        $page = 1;
        do {
            $response = $this->getJson("/api/{$list}?page={$page}")->assertOk();
            $ids = [...$ids, ...$response->json('data.*.id')];

            // Alguien edita un registro ya visto mientras se pasa de página
            $model::find($ids[0])->update($change);
        } while ($page++ < $response->json('meta.last_page'));

        $this->assertCount($response->json('meta.total'), $ids);
        $this->assertCount(count($ids), array_unique($ids));
    }
}
