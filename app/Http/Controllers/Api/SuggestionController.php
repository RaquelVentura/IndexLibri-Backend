<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Models\Category;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SuggestionController extends Controller
{
    private const AMOUNT = 4;

    private const WELCOME_AMOUNT = 2;

    // Pedir un libro dice más del gusto que mirar una categoría
    private const LOAN_WEIGHT = 3;

    public function index(Request $request)
    {
        $user = $request->user();

        $byCategory = $this->favoriteCategories($user)
            ->map(fn (int $id) => $this->candidates($user)->where('category_id', $id)->limit(self::AMOUNT)->get());

        // Alterna entre categorías para que no salgan todos de la misma
        $books = collect(range(0, self::AMOUNT - 1))
            ->flatMap(fn (int $i) => $byCategory->map(fn (Collection $list) => $list->get($i)))
            ->filter()
            ->take(self::AMOUNT);

        $personalized = $books->isNotEmpty();

        if ($books->count() < self::AMOUNT) {
            $books = $books->concat(
                $this->candidates($user)
                    ->whereNotIn('id', $books->pluck('id'))
                    ->limit(self::AMOUNT - $books->count())
                    ->get()
            );
        }

        return BookResource::collection($books->values())->additional(['personalized' => $personalized]);
    }

    // Es pública, para la pantalla de ingreso: solo entrega lo que se ve en una portada
    public function welcome()
    {
        $books = Book::inRandomOrder()->limit(self::WELCOME_AMOUNT)->get();

        return response()->json([
            'data' => $books->map(fn (Book $book) => [
                'id' => $book->id,
                'title' => $book->title,
                'author' => $book->author,
                'cover_url' => $book->coverUrl(),
            ]),
        ]);
    }

    public function visit(Request $request, Category $category)
    {
        DB::statement(
            'INSERT INTO category_visits (user_id, category_id, visits) VALUES (?, ?, 1)
             ON CONFLICT (user_id, category_id) DO UPDATE SET visits = category_visits.visits + 1',
            [$request->user()->id, $category->id]
        );

        return response()->noContent();
    }

    private function favoriteCategories(User $user): Collection
    {
        $scores = DB::table('category_visits')->where('user_id', $user->id)->pluck('visits', 'category_id');

        $loans = Loan::join('books', 'books.id', '=', 'loans.book_id')
            ->where('loans.user_id', $user->id)
            ->where('loans.status', '!=', Loan::CANCELADO)
            ->groupBy('books.category_id')
            ->selectRaw('books.category_id, count(*) as total')
            ->pluck('total', 'category_id');

        foreach ($loans as $categoryId => $total) {
            $scores[$categoryId] = ($scores[$categoryId] ?? 0) + $total * self::LOAN_WEIGHT;
        }

        return $scores->sortDesc()->keys()->take(3)->values();
    }

    private function candidates(User $user): Builder
    {
        return Book::with('category')
            ->where('available_copies', '>', 0)
            ->whereDoesntHave('loans', fn ($query) => $query
                ->where('user_id', $user->id)
                ->whereIn('status', Loan::ACTIVE))
            // Orden al azar que se mantiene durante el día
            ->orderByRaw("md5(books.id || '-' || ? || '-' || ?)", [$user->id, now()->toDateString()]);
    }
}
