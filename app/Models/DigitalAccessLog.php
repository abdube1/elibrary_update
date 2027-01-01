<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class DigitalAccessLog extends Model
{
    protected $fillable = ['book_id', 'user_id', 'action'];
}