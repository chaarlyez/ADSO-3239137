<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// `categories`: catálogo cerrado de cinco categorías fijas (data-model §2).
// La API no lo crea ni lo borra: lo siembra esta migración (Art. V y VI).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('code', 20);                    // clave estable en inglés
            $table->string('name', 40);                    // nombre para el usuario, en español

            $table->unique('code', 'categories_code_unique');
        });

        // Semilla: cinco filas en este orden. El `name` es el que una línea de préstamo
        // congela (data-model §6). `code` en inglés, `name` en español (Art. XI).
        DB::table('categories')->insert([
            ['code' => 'cameras',     'name' => 'Cámaras'],
            ['code' => 'microphones', 'name' => 'Micrófonos'],
            ['code' => 'lights',      'name' => 'Luces'],
            ['code' => 'projectors',  'name' => 'Proyectores'],
            ['code' => 'tripods',     'name' => 'Trípodes'],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
