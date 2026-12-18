<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserProgress extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'user_progress';

    protected $fillable = [
        'user_id',
        'lesson_id',
        'progress_time',
        'is_completed',
        'completed_at'
    ];

    protected $casts = [
        'progress_time' => 'integer',
        'is_completed' => 'boolean',
        'completed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function user(){
        return $this->belongsTo(User::class, 'user_id');
    }

    public function lesson(){
        return $this->belongsTo(Lesson::class, 'lesson_id');
    }

}
