<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Trail extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'trails';
    protected $fillable = [
        'name',
        'created_by',
        'completed_at',
        'is_public'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'completed_at' => 'datetime',
        'is_public' => 'boolean'
    ];

    public function creator(){
        return $this->belongsTo(User::class, 'created_by');
    }

    public function courses(){
        return
            $this->belongsToMany(Course::class, 'trail_has_courses', 'trail_id', 'course_id')
            ->withPivot('order')
            ->orderBy('trail_has_courses.order');
    }
}
