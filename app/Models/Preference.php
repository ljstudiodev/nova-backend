<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Preference extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'preferences';

    protected $fillable = [
        'user_id',
        'entity_id',
        'extras',
        'training_type'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function user(){
        return $this->belongsTo(User::class);
    }

    public function entity(){
        return $this->belongsTo(Entity::class);
    }
}
