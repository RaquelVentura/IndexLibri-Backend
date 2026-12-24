<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Book;
use Illuminate\Http\Request;

class CoverController extends Controller
{
    public function store(Request $request, Book $book)
    {
        $request->validate([
            'cover' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'cover.mimes' => 'La portada debe ser una imagen JPG, PNG o WebP.',
            'cover.max' => 'La portada no puede pesar más de 5 MB.',
            'cover.uploaded' => 'No se pudo recibir la imagen. Prueba con una más liviana.',
        ]);

        $path = $request->file('cover')->store('', 'covers');
        $book->replaceCover($path);

        return new BookResource($book->load('category'));
    }

    public function destroy(Book $book)
    {
        $book->replaceCover(null);

        return new BookResource($book->load('category'));
    }
}
