<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappNumber extends Model
{
    protected $fillable = ['client_id', 'whatsapp_account_id', 'name', 'provider', 'provider_api_url', 'provider_instance_id', 'provider_api_token', 'provider_webhook_token', 'phone_number', 'phone_number_id', 'waba_id', 'business_id', 'meta_access_token', 'app_secret', 'verify_token', 'status'];

    protected $hidden = ['meta_access_token', 'app_secret', 'verify_token', 'provider_api_token', 'provider_webhook_token'];

    protected function casts(): array
    {
        return ['meta_access_token' => 'encrypted', 'app_secret' => 'encrypted', 'verify_token' => 'encrypted', 'provider_api_token' => 'encrypted', 'provider_webhook_token' => 'encrypted'];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(WhatsappAccount::class, 'whatsapp_account_id');
    }
}
