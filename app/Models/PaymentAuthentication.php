<?php

namespace App\Models;

use App\Enums\Payment\Payment3DSStatus;
use Illuminate\Database\Eloquent\Model;

class PaymentAuthentication extends Model
{
    protected $table = 'payment_authentications';
    protected $fillable = [
        'payment_id',
        'md',
        'transaction_id',
        'card_fingerprint',
        'tx_id',
        'xid',
        'protocol',
        'status',
        'eci',
        'cavv',
        'ds_trans_id'
    ];

    protected $casts = [
        'status' => Payment3DSStatus::class,
        'cavv' => 'encrypted',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    public function payment(){
        return $this->belongsTo(Payment::class, 'payment_id');
    }
}
