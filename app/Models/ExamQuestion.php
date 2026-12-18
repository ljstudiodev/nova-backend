<?php

namespace App\Models;

use App\Enums\QuestionTypes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExamQuestion extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'exam_questions';

    protected $fillable = [
        'exam_id',
        'question',
        'question_type',
        'options',
        'correct_answer',
        'score'
    ];

    protected $casts = [
        'question_type' => QuestionTypes::class,
        'options' => 'array',
        'correct_answer' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function exam(){
        return $this->belongsTo(Exam::class, 'exam_id');
    }
}
