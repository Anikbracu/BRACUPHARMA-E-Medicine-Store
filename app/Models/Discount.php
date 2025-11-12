<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'value',
        'type',
        'valid_from',
        'valid_until',
        'usage_limit',
        'times_used',
        'is_active'
    ];
}
