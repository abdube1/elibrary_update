<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'member_id', 'phone', 'department', 'phone_country_code', 'phone_country', 'is_active', 'approval_status'];

    protected $hidden = ['password', 'remember_token', 'national_id', 'national_id_hash'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'national_id' => 'encrypted',
            'is_active' => 'boolean',
            'profile_completed_at' => 'datetime',
        ];
    }

    public static function hashNationalId(string $nationalId): string
    {
        return hash_hmac('sha256', $nationalId, config('app.key'));
    }

    public function loans()
    {
        return $this->hasMany(Loan::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function fines()
    {
        return $this->hasMany(Fine::class);
    }

    public function bookReviews(): HasMany
    {
        return $this->hasMany(BookReview::class);
    }

    public function favoriteBooks(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'book_user_favorites')->withTimestamps();
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(BookDelivery::class);
    }

    public function assignedDeliveries(): HasMany
    {
        return $this->hasMany(BookDelivery::class, 'delivery_person_id');
    }

    public function activeLoans(): HasMany
    {
        return $this->loans()->where('status', 'active');
    }

    public function hasActiveLoanForBook(Book $book): bool
    {
        return $this->activeLoans()
            ->whereHas('copy', fn ($query) => $query->where('book_id', $book->id))
            ->exists();
    }

    public function hasRole(string $role): bool
    {
        return $this->role === $role;
    }

    public function isStaff(): bool
    {
        return in_array($this->role, ['librarian', 'library_head', 'admin'], true);
    }
}
