<?php

declare(strict_types=1);

use App\Application\Port\PasswordHasher;
use App\Application\Port\UserRepository;
use App\Domain\User\Role;
use App\Domain\User\User;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function (): void {
    $this->comment('av-equipment — préstamo de equipos audiovisuales.');
})->purpose('Mensaje de cortesía');

// Provisions the initial administrator from the environment (spec §1, CA-02.3): the deployment
// creates it, never the API. Idempotent: if it already exists, it does nothing. The password
// travels in plaintext only on its way to the hash.
Artisan::command('app:provision-admin', function (UserRepository $users, PasswordHasher $hasher): int {
    $username = strtolower(trim((string) env('ADMIN_USERNAME', '')));
    $password = (string) env('ADMIN_PASSWORD', '');

    if ($username === '' || $password === '') {
        $this->error('Definí ADMIN_USERNAME y ADMIN_PASSWORD en el entorno.');

        return 1;
    }

    if ($users->findByUsername($username) !== null) {
        $this->info("El administrador «{$username}» ya existe; no se hace nada.");

        return 0;
    }

    $users->save(new User(null, $username, $hasher->hash($password), Role::Admin));
    $this->info("Administrador «{$username}» creado.");

    return 0;
})->purpose('Crea el administrador inicial desde ADMIN_USERNAME y ADMIN_PASSWORD');
