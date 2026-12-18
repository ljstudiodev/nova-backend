<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Exam extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'exams';
    protected $fillable = [
        'name',
        'description',
        'created_by',
        'node_id',
        'course_id',
        'duration_minutes',
        'passing_score',
        'max_attempts',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];


    public function node()
    {
        return $this->belongsTo(Node::class, 'node_id');
    }

    public function course(){
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function createdBy(){
        return $this->belongsTo(User::class, 'created_by');
    }

    public function examQuestions(){
        return $this->hasMany(ExamQuestion::class, 'exam_id');
    }

    public function examAttempts(){
        return $this->hasMany(ExamAttempt::class, 'exam_id')->chaperone();
    }
}
