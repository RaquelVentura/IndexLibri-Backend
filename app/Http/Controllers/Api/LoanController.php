<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLoanRequest;
use App\Http\Resources\LoanResource;
use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LoanController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Loan::with(['book', 'user', 'processedBy']);

        if ($user->isCliente()) {
            $query->where('user_id', $user->id);
        }

        if ($status = $request->query('status')) {
            $query->whereIn('status', explode(',', $status));
        }

        $this->markOverdueLoans();

        $loans = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(15);

        return LoanResource::collection($loans);
    }

    public function store(StoreLoanRequest $request)
    {
        $authUser = $request->user();
        $data = $request->validated();

        $targetUserId = $authUser->isCliente() ? $authUser->id : ($data['user_id'] ?? $authUser->id);

        // Los bloqueos ponen en fila los pedidos simultáneos del mismo usuario o libro.
        $loan = DB::transaction(function () use ($authUser, $data, $targetUserId) {
            $targetUser = User::lockForUpdate()->findOrFail($targetUserId);
            $this->ensureCanBorrow($targetUser, $authUser);

            $activeLoans = Loan::where('user_id', $targetUser->id)
                ->whereIn('status', Loan::ACTIVE)
                ->count();

            $maxActive = (int) config('app.loan_max_active_per_user', env('LOAN_MAX_ACTIVE_PER_USER', 3));

            if ($activeLoans >= $maxActive) {
                throw ValidationException::withMessages([
                    'user_id' => ["El usuario ya alcanzó el máximo de {$maxActive} préstamos activos o solicitudes pendientes."],
                ]);
            }

            $book = Book::lockForUpdate()->findOrFail($data['book_id']);

            if (! $book->isAvailable()) {
                throw ValidationException::withMessages([
                    'book_id' => ['El libro no tiene ejemplares disponibles en este momento.'],
                ]);
            }

            $loanDays = (int) env('LOAN_DEFAULT_DAYS', 14);
            $isSelfRequest = $authUser->isCliente();

            $loan = Loan::create([
                'book_id' => $book->id,
                'user_id' => $targetUser->id,
                'processed_by' => $isSelfRequest ? null : $authUser->id,
                'loan_date' => now()->toDateString(),
                'due_date' => now()->addDays($loanDays)->toDateString(),
                'status' => $isSelfRequest ? Loan::SOLICITADO : Loan::PRESTADO,
                'condition_out' => $data['condition'] ?? null,
                'condition_out_notes' => $data['condition_notes'] ?? null,
            ]);

            $book->decrementAvailability();

            return $loan;
        });

        return new LoanResource($loan->load(['book', 'user', 'processedBy']));
    }

    public function approve(Request $request, Loan $loan)
    {
        if ($loan->status !== Loan::SOLICITADO) {
            throw ValidationException::withMessages([
                'status' => ['Esta solicitud ya fue procesada.'],
            ]);
        }

        $review = $this->validateCondition($request);
        $this->ensureCanBorrow($loan->user, $request->user());

        $loanDays = (int) env('LOAN_DEFAULT_DAYS', 14);

        $loan->update([
            'status' => Loan::PRESTADO,
            'processed_by' => $request->user()->id,
            'loan_date' => now()->toDateString(),
            'due_date' => now()->addDays($loanDays)->toDateString(),
            'condition_out' => $review['condition'],
            'condition_out_notes' => $review['condition_notes'] ?? null,
        ]);

        return new LoanResource($loan->load(['book', 'user', 'processedBy']));
    }

    public function reject(Request $request, Loan $loan)
    {
        if ($loan->status !== Loan::SOLICITADO) {
            throw ValidationException::withMessages([
                'status' => ['Esta solicitud ya fue procesada.'],
            ]);
        }

        $loan->update([
            'status' => Loan::CANCELADO,
            'processed_by' => $request->user()->id,
        ]);

        $loan->book->incrementAvailability();

        return new LoanResource($loan->load(['book', 'user', 'processedBy']));
    }

    public function returnLoan(Request $request, Loan $loan)
    {
        if ($loan->status !== Loan::PRESTADO && $loan->status !== Loan::ATRASADO) {
            throw ValidationException::withMessages([
                'status' => ['Este préstamo ya fue cerrado previamente.'],
            ]);
        }

        $review = $this->validateCondition($request, ['damaged' => ['required', 'boolean']]);

        $loan->markAsReturned([
            'condition_in' => $review['condition'],
            'condition_in_notes' => $review['condition_notes'] ?? null,
            'damaged' => $review['damaged'],
        ]);
        $loan->processed_by = $request->user()->id;
        $loan->save();

        return new LoanResource($loan->load(['book', 'user', 'processedBy']));
    }

    // Con varios ejemplares no se sabe cuál es cuál, así que no se sugiere nada
    public function lastCondition(Book $book)
    {
        $last = $book->total_copies === 1
            ? $book->loans()->whereNotNull('condition_in')->orderByDesc('return_date')->orderByDesc('id')->first()
            : null;

        return response()->json([
            'condition' => $last?->condition_in,
            'condition_notes' => $last?->condition_in_notes,
        ]);
    }

    private function validateCondition(Request $request, array $extra = []): array
    {
        return $request->validate([
            'condition' => ['required', Rule::in(Loan::CONDITIONS)],
            'condition_notes' => ['nullable', 'string', 'max:500'],
            ...$extra,
        ]);
    }

    private function ensureCanBorrow(User $reader, User $viewer): void
    {
        if ($reader->lending_block_reason === null) {
            return;
        }

        // Al lector no se le muestra el motivo
        throw ValidationException::withMessages([
            'user_id' => [$viewer->isCliente()
                ? 'Por ahora no puedes pedir préstamos. Habla con la biblioteca.'
                : "{$reader->name} está en «No prestar por ahora». Quítale la marca en su historial para prestarle."],
        ]);
    }

    private function markOverdueLoans(): void
    {
        Loan::where('status', Loan::PRESTADO)
            ->whereDate('due_date', '<', now()->toDateString())
            ->update(['status' => Loan::ATRASADO]);
    }
}
