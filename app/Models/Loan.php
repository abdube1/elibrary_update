<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
    protected $fillable = ['book_copy_id', 'user_id', 'issued_by', 'issue_date', 'due_date', 'return_date', 'status'];

    protected function casts(): array
    {
        return [
            'issue_date' => 'datetime',
            'return_date' => 'datetime',
        ];
    }

    public function copy()
    {
        return $this->belongsTo(BookCopy::class, 'book_copy_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function fine()
    {
        return $this->hasOne(Fine::class);
    }

    public function returnRequests(): HasMany
    {
        return $this->hasMany(LoanReturnRequest::class);
    }

    public function overdueDays(?Carbon $asOf = null): int
    {
        $end = Carbon::parse($this->return_date ?? $asOf ?? Carbon::now())->startOfDay();
        $due = Carbon::parse($this->due_date)->startOfDay();

        return max(0, (int) $due->diffInDays($end));
    }
}
