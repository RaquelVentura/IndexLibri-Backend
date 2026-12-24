<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'title',
        'author',
        'isbn',
        'publisher',
        'published_year',
        'total_copies',
        'available_copies',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'total_copies' => 'integer',
            'available_copies' => 'integer',
            'published_year' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('covers')->url($this->cover_path) : null;
    }

    public function replaceCover(?string $path): void
    {
        $previous = $this->cover_path;
        $this->forceFill(['cover_path' => $path])->save();

        if ($previous) {
            $this->deleteCoverFile($previous);
        }
    }

    private function deleteCoverFile(string $path): void
    {
        // Si MinIO falla solo queda un archivo sin usar
        rescue(fn () => Storage::disk('covers')->delete($path));
    }

    protected static function booted(): void
    {
        static::deleted(function (Book $book) {
            if ($book->cover_path) {
                $book->deleteCoverFile($book->cover_path);
            }
        });
    }

    public function isAvailable(): bool
    {
        return $this->available_copies > 0;
    }

    public function decrementAvailability(): void
    {
        $this->decrement('available_copies');
    }

    public function incrementAvailability(): void
    {
        if ($this->available_copies < $this->total_copies) {
            $this->increment('available_copies');
        }
    }
}
