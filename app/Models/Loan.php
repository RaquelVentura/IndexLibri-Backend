<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Loan extends Model
{
    use HasFactory;

    public const SOLICITADO = 'solicitado';
    public const PRESTADO = 'prestado';
    public const DEVUELTO = 'devuelto';
    public const ATRASADO = 'atrasado';
    public const CANCELADO = 'cancelado';

    // Ocupan un ejemplar
    public const ACTIVE = [self::SOLICITADO, self::PRESTADO, self::ATRASADO];

    // Estado físico del libro al salir y al volver
    public const CONDITIONS = ['como_nuevo', 'bueno', 'desgastado', 'rayado', 'roto'];

    protected $fillable = [
        'book_id',
        'user_id',
        'processed_by',
        'loan_date',
        'due_date',
        'return_date',
        'status',
        'condition_out',
        'condition_out_notes',
        'condition_in',
        'condition_in_notes',
        'damaged',
    ];

    protected function casts(): array
    {
        return [
            'loan_date' => 'date',
            'due_date' => 'date',
            'return_date' => 'date',
            'damaged' => 'boolean',
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function processedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function isOverdue(): bool
    {
        return $this->status === self::PRESTADO && $this->due_date->isPast();
    }

    // Entregados después de la fecha límite, o todavía sin entregar
    public function scopeLate(Builder $query): void
    {
        $query->where(fn (Builder $late) => $late
            ->where(fn (Builder $returned) => $returned
                ->where('status', self::DEVUELTO)
                ->whereColumn('return_date', '>', 'due_date'))
            ->orWhere(fn (Builder $open) => $open
                ->whereIn('status', [self::PRESTADO, self::ATRASADO])
                ->whereDate('due_date', '<', now()->toDateString())));
    }

    public function markAsReturned(array $review): void
    {
        $this->update([
            ...$review,
            'status' => self::DEVUELTO,
            'return_date' => now()->toDateString(),
        ]);
        $this->book->incrementAvailability();
    }
}
