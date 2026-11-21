<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// `users`: administradores y auxiliares (data-model §3). El docente NO es usuario.
// El `admin` lo provisiona el despliegue; nadie lo crea por la API (CA-02.3).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('username', 50);                      // en minúsculas y recortado
            $table->string('password_hash', 255);                // Argon2id; nunca se devuelve ni se registra (Art. IX)
            $table->string('role', 20);                          // 'admin' | 'assistant'
            $table->timestampTz('created_at')->useCurrent();

            $table->unique('username', 'users_username_unique');  // usuario único (CA-02.2)
        });

        // El rol solo admite los dos valores del dominio (data-model §3).
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin', 'assistant'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
