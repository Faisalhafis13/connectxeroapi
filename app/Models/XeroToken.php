<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class XeroToken extends Model
{
    protected $fillable = [
        'tenant_id',
        'access_token',
        'refresh_token',
        'expires_at',
    ];
}
