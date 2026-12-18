<?php

namespace App\Models;

use App\Enums\ActivityTypes;
use App\Enums\DeviceTypes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Activity extends Model
{
    use HasFactory;

    protected $table = 'activities';

    protected $fillable = [
        'activity_type',
        'exam_attempt_id',
        'user_progress_id',
        'payment_id',
        'ip_address',
        'browser',
        'os',
        'device_type',
        'device',
        'robot',
    ];

    protected $casts = [
        'activity_type' => ActivityTypes::class,
        'device_type' => DeviceTypes::class,
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function exam_attempt(){
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function user_progress(){
        return $this->belongsTo(UserProgress::class, 'user_progress_id');
    }

    public function payment(){
        return $this->belongsTo(Payment::class, 'payment_id');
    }
}
