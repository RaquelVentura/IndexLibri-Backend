<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function index(Request $request)
    {
        $query = Book::with('category');

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'ilike', "%{$search}%")
                    ->orWhere('author', 'ilike', "%{$search}%")
                    ->orWhere('isbn', 'ilike', "%{$search}%");
            });
        }

        if ($categoryId = $request->query('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($request->boolean('only_available')) {
            $query->where('available_copies', '>', 0);
        }

        $books = $query->orderBy('title')->orderBy('id')->paginate(15);

        return BookResource::collection($books);
    }

    public function show(Book $book)
    {
        return new BookResource($book->load('category'));
    }

    public function store(StoreBookRequest $request)
    {
        $data = $request->validated();
        $data['available_copies'] = $data['total_copies'];

        $book = Book::create($data);

        return new BookResource($book->load('category'));
    }

    public function update(UpdateBookRequest $request, Book $book)
    {
        $data = $request->validated();

        if (isset($data['total_copies'])) {
            $difference = $data['total_copies'] - $book->total_copies;
            $book->available_copies = max(0, $book->available_copies + $difference);
        }

        $book->fill($data);
        $book->save();

        return new BookResource($book->load('category'));
    }

    public function destroy(Book $book)
    {
        $book->delete();

        return response()->json(['message' => 'Libro eliminado.']);
    }
}
