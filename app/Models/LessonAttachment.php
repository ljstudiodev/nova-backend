<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LessonAttachment extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'lesson_attachments';

    protected $fillable = [
        'lesson_id',
        'name',
        'file_path'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function lesson() {
        return $this->belongsTo(Lesson::class, 'lesson_id');
    }
}
