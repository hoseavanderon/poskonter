<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SecretHabitMark extends Model
{
    protected $fillable = [
        'marked_on',
        'status',
    ];

    protected $casts = [
        'marked_on' => 'date',
    ];
}
