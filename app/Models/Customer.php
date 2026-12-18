<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Customer extends Model
{
    use SoftDeletes;
    use HasFactory;

    protected $table = 'customers';

    protected $fillable = [
        'tenant_id',
        'company_alias',
        'company_name',
        'company_doc',
        'phone',
        'site',
        'country_id',
        'state',
        'city',
        'zipcode',
        'address'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];


    public function country(){
        return $this->belongsTo(Country::class);
    }

    public function tenant(){
        return $this->belongsTo(Tenant::class);
    }
}
