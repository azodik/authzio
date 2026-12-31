<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OAuthDeviceCode extends Model
{
    protected $table = 'oauth_device_codes';

    protected $primaryKey = 'device_code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'device_code',
        'user_code',
        'organization_id',
        'client_id',
        'scopes',
        'status',
        'user_id',
        'interval',
        'last_polled_at',
        'expires_at',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return [
            'scopes' => 'array',
            'expires_at' => 'datetime',
            'last_polled_at' => 'datetime',
        ];
    }
}
