<?php

namespace App\Models;

use App\Enums\SubscriptionReasons;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    use HasFactory;

    protected $table = 'subscriptions';

    protected $fillable = [
        'subscriber_id',
        'publisher_id',
        'reason'
    ];

    protected $casts = [
        'reason' => SubscriptionReasons::class,
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function subscriber(){
        return $this->belongsTo(User::class, 'subscriber_id');
    }

    public function publisher(){
        return $this->belongsTo(User::class, 'publisher_id');
    }
}
