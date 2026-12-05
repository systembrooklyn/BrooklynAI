<?php

namespace App\Modules\Integrations\Infrastructure\Eloquent;

use Illuminate\Database\Eloquent\Model;

class PickerTicketModel extends Model
{
    protected $table = 'picker_tickets';

    protected $fillable = [
        'user_id',
        'ticket_hash',
        'file_id',
        'name',
        'mime_type',
        'resource_type',
        'web_view_link',
        'consumed_at',
        'expires_at',
    ];

    protected $casts = [
        'consumed_at' => 'datetime',
        'expires_at' => 'datetime',
    ];
}
