<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Tenant extends Model
{
    use SoftDeletes;
    use HasFactory;

    protected $table = 'tenants';

    protected $fillable = [
        'name',
        'domain',
        'logo',
        'is_default',
        'icon',
        'video_path',
        'dominant_color',
        'secondary_color'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'is_default' => 'boolean',
    ];

    static function getDefaultTenant(){
        return self::where('is_default', 1)->first();
    }

    function users(){
        return $this->hasMany(User::class, 'tenant_id');
    }
}
