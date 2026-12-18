<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Entity extends Model
{
    use SoftDeletes;
    use HasFactory;

    protected $table = 'entities';

    protected $fillable = [
        'name',
        'logo',
        'dominant_color',
        'secondary_color'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

}
