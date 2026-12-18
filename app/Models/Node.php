<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Node extends Model
{
    use SoftDeletes;
    use HasFactory;

    protected $table = 'nodes';

    protected $fillable = [
        'name',
        'course_id',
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

    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function lessons()
    {
        return $this->hasMany(Lesson::class, 'node_id');
    }

    public function exam()
    {
        return $this->hasOne(Exam::class, 'node_id');
    }

    public function examActive(){
        return $this->hasOne(Exam::class, 'node_id')->where('is_active', true);
    }
}
