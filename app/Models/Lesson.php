<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lesson extends Model
{
    use SoftDeletes;
    use HasFactory;

    protected $table = 'lessons';

    protected $fillable = [
        'name',
        'node_id',
        'video_path',
        'thumbnail_path',
        'order'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];


    protected static function boot()
    {
        parent::boot();

        static::addGlobalScope('order', function ($builder) {
            $builder->orderBy('order', 'asc');
        });
    }

    public function node()
    {
        return $this->belongsTo(Node::class, 'node_id');
    }

    public function attachments()
    {
        return $this->hasMany(LessonAttachment::class, 'lesson_id');
    }
}
