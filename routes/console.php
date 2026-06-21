<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('platform-admin:create {email} {password} {--name=Главный администратор}', function (string $email, string $password): void {
    $name = $this->option('name');

    if (! is_string($name) || trim($name) === '') {
        $name = 'Главный администратор';
    }

    $user = User::query()->updateOrCreate(
        ['email' => $email],
        [
            'organization_id' => null,
            'name' => $name,
            'password' => $password,
            'role' => User::ROLE_PLATFORM_ADMIN,
        ],
    );

    $user->forceFill([
        'email_verified_at' => now(),
    ])->save();

    $this->info("Главный администратор {$user->email} готов.");
})->purpose('Create or update a platform administrator account');
