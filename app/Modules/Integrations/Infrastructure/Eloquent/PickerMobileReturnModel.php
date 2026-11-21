<?php

namespace App\Modules\Integrations\Infrastructure\Eloquent;

use Illuminate\Database\Eloquent\Model;

class PickerMobileReturnModel extends Model
{
    protected $table = 'picker_mobile_returns';

    protected $fillable = [
        'user_id',
        'token_hash',
        'status',
        'picker_ticket_id',
        'raw_ticket',
        'error_code',
        'consumed_at',
        'expires_at',
    ];

    protected $casts = [
        'raw_ticket' => 'encrypted',
        'consumed_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    protected $hidden = [
        'raw_ticket',
    ];
}
