<?php

namespace Tests;

use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        // Las pruebas vacían la base: nunca deben correr sobre la real.
        $database = $app['config']->get('database.connections.pgsql.database');
        if (! str_ends_with((string) $database, '_test')) {
            throw new RuntimeException("Las pruebas no pueden usar la base [{$database}].");
        }

        return $app;
    }

    protected function createUser(string $role = Role::CLIENTE): User
    {
        return User::create([
            'role_id' => Role::firstOrCreate(['name' => $role])->id,
            'name' => 'Usuario de prueba',
            'email' => uniqid().'@example.com',
            'password' => 'solo-para-pruebas',
            'active' => true,
        ]);
    }

    protected function createBook(int $copies = 1): Book
    {
        return Book::create([
            'category_id' => Category::firstOrCreate(['name' => 'Pruebas'])->id,
            'title' => 'Libro de prueba',
            'author' => 'Autor',
            'total_copies' => $copies,
            'available_copies' => $copies,
        ]);
    }

    protected function createLoan(User $user, string $status): Loan
    {
        return Loan::create([
            'book_id' => $this->createBook()->id,
            'user_id' => $user->id,
            'loan_date' => now()->subDays(30)->toDateString(),
            'due_date' => now()->subDays(16)->toDateString(),
            'status' => $status,
        ]);
    }
}
