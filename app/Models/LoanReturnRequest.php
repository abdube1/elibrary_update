<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanReturnRequest extends Model
{
    protected $fillable = [
        'loan_id',
        'user_id',
        'processed_by',
        'status',
        'requested_at',
        'received_at',
        'processed_at',
        'fine_amount',
    ];

    protected function casts(): array
    {
        return [
            'requested_at' => 'datetime',
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
            'fine_amount' => 'decimal:2',
        ];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
