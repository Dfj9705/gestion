<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
Artisan::command('demo:iniciar', function () {
    if (! app()->isLocal()) {
        return 1;
    }
    $email = 'admin@gestion.test';
    if (User::whereEmail($email)->exists()) {
        return;
    }
    $password = Str::random(18);
    User::create(['role_id' => Role::where('administrador', true)->firstOrFail()->id, 'name' => 'Administrador', 'email' => $email, 'password' => $password]);
    $this->line($password);
});
