<?php

namespace App\Models;

use App\Enums\NfseStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Nfse extends Model
{
    use SoftDeletes;
    use HasFactory;

    protected $table = 'nfes';
    protected $fillable = [
        'invoice_id',
        'payment_id',
        'status',
    ];

    protected $casts = [
        'status' => NfseStatus::class,
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function payment(){
        return $this->belongsTo(Payment::class, 'payment_id');
    }
}
