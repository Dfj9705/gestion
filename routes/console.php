<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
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
    DB::transaction(fn () => User::create(['name' => 'Administrador', 'email' => $email, 'password' => $password])->assignRole(Role::where('administrador', true)->firstOrFail()));
    $this->line($password);
});

Artisan::command('gestion:administrador', function () {
    if (User::exists()) {
        $this->error('Ya existen usuarios. Utiliza el panel para administrar sus accesos.');

        return 1;
    }
    $nombre = $this->ask('Nombre del administrador');
    $correo = $this->ask('Correo');
    $clave = $this->secret('Contraseña (12 a 72 caracteres)');
    $confirmacion = $this->secret('Repite la contraseña');
    if (! filter_var($correo, FILTER_VALIDATE_EMAIL) || blank($nombre) || strlen($clave ?? '') < 12 || strlen($clave) > 72 || $clave !== $confirmacion) {
        $this->error('Revisa los datos y la confirmación.');

        return 1;
    }
    DB::transaction(fn () => User::create(['name' => $nombre, 'email' => $correo, 'password' => $clave])->assignRole(Role::where('administrador', true)->firstOrFail()));
    $this->info('Administrador creado.');
});
