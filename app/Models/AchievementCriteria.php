<?php

namespace App\Models;

use App\Enums\AchievementMetrics;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class AchievementCriteria extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'achievement_criteria';
    protected $fillable = [
        'achievement_id',
        'metric',
        'target_value',
        'course_id',
        'trail_id',
        'training_id',
        'exam_id'
    ];
    protected $casts = [
        'metric' => AchievementMetrics::class,
        'target_value' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /** Item a que o critério se refere; null quando é por contagem total. */
    public function itemId(): ?int{
        $column = $this->metric->itemColumn();

        return $column === null ? null : $this->{$column};
    }

    /** Registros que contam para este critério (usado na concessão e no progresso). */
    public function matchingRecords(Collection $records): Collection{
        $itemId = $this->itemId();

        return $itemId === null ? $records : $records->where($this->metric->recordItemKey(), $itemId);
    }

    public function achievement(){
        return $this->belongsTo(Achievement::class, 'achievement_id');
    }

    public function course(){
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function trail(){
        return $this->belongsTo(Trail::class, 'trail_id');
    }

    public function training(){
        return $this->belongsTo(Training::class, 'training_id');
    }

    public function exam(){
        return $this->belongsTo(Exam::class, 'exam_id');
    }
}
