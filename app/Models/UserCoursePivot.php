<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserCoursePivot extends Pivot
{
    use SoftDeletes;

    protected $table = 'user_has_courses';

    protected $casts = [
        'is_completed' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    protected $fillable = [
        'user_id',
        'course_id',
        'vendor_id',
        'payment_id',
        'completed_at',
        'created_at',
        'updated_at',
    ];

    public function vendor(){
        return $this->belongsTo(User::class,'vendor_id');
    }

    public function user(){
        return $this->belongsTo(User::class,'user_id');
    }

    public function course(){
        return $this->belongsTo(Course::class,'course_id');
    }
}
