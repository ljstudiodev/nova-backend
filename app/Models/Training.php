<?php

namespace App\Models;

use App\Enums\TrainingTypes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class
Training extends Model
{
    use SoftDeletes;
    use HasFactory;

    protected $table = 'trainings';

    protected $fillable = [
        'name',
        'training_type',
        'entity_id',
    ];

    protected $casts = [
        'training_type' => TrainingTypes::class,
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function entity(){
        return $this->belongsTo(Entity::class);
    }

    public function courses(){
        return $this->hasMany(Course::class, 'training_id');
    }
}
