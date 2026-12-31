<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class OAuthParRequest extends Model
{
    use HasUuids;

    protected $table = 'oauth_par_requests';

    protected $fillable = [
        'request_uri',
        'organization_id',
        'client_id',
        'params',
        'expires_at',
        'consumed_at',
    ];

    protected function casts(): array
    {
        return [
            'params' => 'array',
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
        ];
    }
}
