<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiException extends Model
{
    protected $table = 'api_exceptions';
    protected $fillable = [
        'user_id',
        'ip',
        'type',
        'message',
        'error',
        'trace',
        'file',
        'line',
        'url',
        'method',
        'request'
    ];

    protected $casts = [
        'error' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function user(){
        return $this->belongsTo(User::class);
    }
}
