<?php

namespace App\Modules\Integrations\Infrastructure\Eloquent;

use Illuminate\Database\Eloquent\Model;

class PickerSessionModel extends Model
{
    protected $table = 'picker_sessions';

    protected $fillable = [
        'user_id',
        'nonce_hash',
        'platform',
        'resource_type',
        'consumed_at',
        'expires_at',
    ];

    protected $casts = [
        'consumed_at' => 'datetime',
        'expires_at' => 'datetime',
    ];
}

