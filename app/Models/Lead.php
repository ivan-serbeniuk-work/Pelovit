<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'contact_method',
        'company',
        'details',
        'source',
        'utm',
        'status',
    ];

    protected $casts = [
        'utm' => 'array',
    ];
}
