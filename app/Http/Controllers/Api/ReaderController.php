<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Http\Request;

// Cómo cuida los libros cada lector. Solo para el personal
class ReaderController extends Controller
{
    public function show(User $user)
    {
        abort_unless($user->isCliente(), 404);

        $damaged = $user->loans()->with('book')
            ->where('damaged', true)
            ->orderByDesc('return_date')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'notes' => $user->notes,
            'lending_block_reason' => $user->lending_block_reason,
            'returned_well' => $user->loans()->whereNotNull('condition_in')->where('damaged', false)->count(),
            'damaged' => $damaged->count(),
            'late' => $user->loans()->late()->count(),
            'damaged_loans' => $damaged->map(fn (Loan $loan) => [
                'id' => $loan->id,
                'book' => $loan->book?->title,
                'return_date' => $loan->return_date?->format('d/m/Y'),
                'condition_out' => $loan->condition_out,
                'condition_out_notes' => $loan->condition_out_notes,
                'condition_in' => $loan->condition_in,
                'condition_in_notes' => $loan->condition_in_notes,
            ]),
        ]);
    }

    public function update(Request $request, User $user)
    {
        abort_unless($user->isCliente(), 404);

        $user->update($request->validate([
            'notes' => ['present', 'nullable', 'string', 'max:2000'],
            'lending_block_reason' => ['present', 'nullable', 'string', 'max:300'],
        ]));

        return $this->show($user);
    }
}
