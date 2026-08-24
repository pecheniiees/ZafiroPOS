<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IncomingMessage extends Model
{
    protected $fillable = ['client_id', 'whatsapp_number_id', 'provider_message_id', 'phone', 'type', 'content', 'received_at'];

    protected function casts(): array
    {
        return ['content' => 'array', 'received_at' => 'datetime'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function whatsappNumber(): BelongsTo
    {
        return $this->belongsTo(WhatsappNumber::class);
    }
}
