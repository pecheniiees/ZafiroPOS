<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrganizationWhatsappSetting extends Model
{
    protected $fillable = [
        'organization_id',
        'phone_number_id',
        'business_account_id',
        'display_phone_number',
        'verify_token',
        'app_secret',
        'access_token',
        'gateway_api_key',
        'gateway_webhook_secret',
        'enabled',
    ];

    protected $hidden = ['app_secret', 'access_token', 'gateway_api_key', 'gateway_webhook_secret'];

    protected function casts(): array
    {
        return [
            'verify_token' => 'encrypted',
            'app_secret' => 'encrypted',
            'access_token' => 'encrypted',
            'gateway_api_key' => 'encrypted',
            'gateway_webhook_secret' => 'encrypted',
            'enabled' => 'boolean',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
