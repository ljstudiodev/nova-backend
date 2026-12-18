<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamAttempt extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'exam_attempts';

    protected $fillable = [
        'user_id',
        'exam_id',
        'attempt_number',
        'score',
        'passed',
        'answers',
        'started_at',
        'completed_at'
    ];

    protected $casts = [
        'passed' => 'boolean',
        'answers' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function user(){
        return $this->belongsTo(User::class, 'user_id');
    }

    public function exam(){
        return $this->belongsTo(Exam::class, 'exam_id');
    }
}
