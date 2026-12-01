<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable('title', 'author', 'publisher', 'published_date', 'isbn', 'normalized_isbn', 'description', 'cover_image_path', 'status', 'category_id')]
class Book extends Model
{
    public const STATUS_AVAILABLE = 'available';

    public const STATUS_RESERVED = 'reserved';

    public const STATUS_RENTED = 'rented';

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function bookRentalRequests(): HasMany
    {
        return $this->hasMany(BookRentalRequest::class);
    }

    public function isAvailable(): bool
    {
        return $this->status === self::STATUS_AVAILABLE;
    }

    public static function normalizeIsbn(?string $isbn): ?string
    {
        if ($isbn === null) {
            return null;
        }

        $normalizedIsbn = strtoupper(preg_replace('/[\s-]+/', '', trim($isbn)) ?? '');

        return $normalizedIsbn === '' ? null : $normalizedIsbn;
    }

    protected static function booted(): void
    {
        static::saving(function (Book $book): void {
            $book->normalized_isbn = self::normalizeIsbn($book->isbn);
        });
    }

    public function hasLendableIsbn(): bool
    {
        return preg_match('/\A(?:\d{13}|\d{9}[\dX])\z/', $this->normalized_isbn ?? '') === 1;
    }

    public function canRequestBook(int $userId): bool
    {
        if (! $this->hasLendableIsbn()) {
            return false;
        }
        // 貸出状態
        $isRentalAvailable = $this->isAvailable();
        // 貸出申請状態
        $hasRentalRequest = $this->bookRentalRequests()->where('user_id', $userId)->active()->exists();

        return $isRentalAvailable && ! $hasRentalRequest;
    }

    public function scopeSearch(Builder $query, string $keyword): Builder
    {
        return $query->where(function (Builder $query) use ($keyword) {
            $query->where('title', 'LIKE', "%{$keyword}%")
                ->orWhere('author', 'LIKE', "%{$keyword}%");
        });
    }

    public function label(): string
    {
        return match ($this->status) {
            self::STATUS_AVAILABLE => '貸出可',
            self::STATUS_RESERVED => '貸出準備中',
            self::STATUS_RENTED => '貸出中',
            default => '状態不明',
        };
    }
}
