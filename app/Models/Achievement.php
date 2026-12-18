<?php

namespace App\Models;

use App\Enums\AchievementBackgroundColors;
use App\Enums\AchievementIcons;
use App\Enums\AchievementLevels;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Achievement extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'achievements';
    protected $fillable = [
        'family_key',
        'name',
        'description',
        'level',
        'icon_key',
        'background_color',
        'is_active',
        'created_by'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'level' => AchievementLevels::class,
        'icon_key' => AchievementIcons::class,
        'background_color' => AchievementBackgroundColors::class
    ];

    public function createdBy(){
        return $this->belongsTo(User::class, 'created_by');
    }

    public function users(){
        return $this->belongsToMany(
            User::class, 'user_has_achievements', 'achievement_id', 'user_id'
        );
    }

    public function criteria(){
        return $this->hasMany(AchievementCriteria::class, 'achievement_id');
    }
}
