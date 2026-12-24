<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;

class DemoBookSeeder extends Seeder
{
    /** Categoría => [título, autor, año, ejemplares] */
    private const BOOKS = [
        'Novela' => [
            ['Cien años de soledad', 'Gabriel García Márquez', 1967, 4],
            ['Don Quijote de la Mancha', 'Miguel de Cervantes', 1605, 3],
            ['La casa de los espíritus', 'Isabel Allende', 1982, 2],
            ['Pedro Páramo', 'Juan Rulfo', 1955, 2],
            ['Rayuela', 'Julio Cortázar', 1963, 1],
        ],
        'Literatura salvadoreña' => [
            ['Cuentos de barro', 'Salarrué', 1933, 5],
            ['Un día en la vida', 'Manlio Argueta', 1980, 3],
            ['Cenizas de Izalco', 'Claribel Alegría y Darwin J. Flakoll', 1966, 2],
            ['Las historias prohibidas del Pulgarcito', 'Roque Dalton', 1974, 3],
        ],
        'Historia y ensayo' => [
            ['Las venas abiertas de América Latina', 'Eduardo Galeano', 1971, 2],
            ['El laberinto de la soledad', 'Octavio Paz', 1950, 2],
            ['Sapiens', 'Yuval Noah Harari', 2011, 3],
        ],
        'Técnico' => [
            ['Clean Code', 'Robert C. Martin', 2008, 2],
            ['The Pragmatic Programmer', 'Andrew Hunt y David Thomas', 1999, 1],
            ['Design Patterns', 'Erich Gamma, Richard Helm, Ralph Johnson y John Vlissides', 1994, 1],
        ],
    ];

    public function run(): void
    {
        foreach (self::BOOKS as $categoryName => $books) {
            $category = Category::firstOrCreate(['name' => $categoryName]);

            foreach ($books as [$title, $author, $year, $copies]) {
                Book::firstOrCreate(
                    ['title' => $title, 'author' => $author],
                    [
                        'category_id' => $category->id,
                        'published_year' => $year,
                        'total_copies' => $copies,
                        'available_copies' => $copies,
                    ]
                );
            }
        }
    }
}
