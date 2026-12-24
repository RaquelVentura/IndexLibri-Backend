<?php

namespace App\Models;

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

    protected $fillable = [
        'book_id',
        'user_id',
        'processed_by',
        'loan_date',
        'due_date',
        'return_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'loan_date' => 'date',
            'due_date' => 'date',
            'return_date' => 'date',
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

    public function markAsReturned(): void
    {
        $this->update([
            'status' => self::DEVUELTO,
            'return_date' => now()->toDateString(),
        ]);
        $this->book->incrementAvailability();
    }
}
