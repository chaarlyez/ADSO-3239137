<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// `users`: administrators and assistants (data-model §3). A teacher is NOT a user.
// The `admin` is provisioned by the deployment; no one creates it through the API (CA-02.3).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('username', 50);                      // lowercase and trimmed
            $table->string('password_hash', 255);                // Argon2id; never returned or logged (Art. IX)
            $table->string('role', 20);                          // 'admin' | 'assistant'
            $table->timestampTz('created_at')->useCurrent();

            $table->unique('username', 'users_username_unique');  // unique username (CA-02.2)
        });

        // The role only admits the two domain values (data-model §3).
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('admin', 'assistant'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
