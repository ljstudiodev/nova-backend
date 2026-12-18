<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use SoftDeletes;
    use HasFactory;

    protected $table = 'courses';

    protected $fillable = [
        'name',
        'training_id',
        'price',
        'workload',
        'course_dependency_id',
        'certificate_validity_months',
        'created_by',
        'instructor_id',
        'supervisor_id',
        'video_path',
        'thumbnail_path',
        'is_active'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'price' => 'integer',
        'workload' => 'integer',
        'is_active' => 'boolean'
    ];

    public function nodes()
    {
        return $this->hasMany(Node::class, 'course_id');
    }

    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(Lesson::class, Node::class);
    }

    public function training()
    {
        return $this->belongsTo(Training::class, 'training_id');
    }

    public function dependency(){
        return $this->belongsTo(Course::class, 'course_dependency_id');
    }

    public function created_by_user(){
        return $this->belongsTo(User::class, 'created_by');
    }

    public function supervisor(){
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function instructor(){
        return $this->belongsTo(User::class, 'instructor_id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'user_has_courses', 'course_id', 'user_id')
            ->using(UserCoursePivot::class)
            ->wherePivotNull('deleted_at');
    }

    public function exam(){
        return $this->hasOne(Exam::class, 'course_id')->whereNull('node_id');
    }

    public function examActive(){
        return $this->hasOne(Exam::class, 'course_id')->whereNull('node_id')->where('is_active', true);
    }

    public function coursesNotOwned(int $user_id)
    {
        return $this->whereDoesntHave('users', function ($query) use ($user_id) {
            $query->where('users.id', $user_id);
        });
    }
}
