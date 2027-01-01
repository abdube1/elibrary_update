<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class BookCopy extends Model
{
    protected $fillable = ['book_id', 'branch_id', 'barcode', 'status'];
    public function book()
    {
        return $this->belongsTo(Book::class);
    }
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
    public function loans()
    {
        return $this->hasMany(Loan::class);
    }
}