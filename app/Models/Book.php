<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    protected $fillable = [
        'title',
        'subtitle',
        'author',
        'publisher',
        'publication_year',
        'isbn_13',
        'call_number',
        'type',
        'category_id',
        'description',
        'cover_image',
        'has_digital',
        'digital_file_path',
        'is_downloadable',
    ];

    protected function casts(): array
    {
        return [
            'publication_year' => 'integer',
            'has_digital' => 'boolean',
            'is_downloadable' => 'boolean',
        ];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function copies()
    {
        return $this->hasMany(BookCopy::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(BookReview::class);
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'book_user_favorites')->withTimestamps();
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(BookDelivery::class);
    }

    public function totalCopies()
    {
        return $this->copies()->count();
    }

    public function availableCopies()
    {
        return $this->copies()->where('status', 'available')->count();
    }
}
