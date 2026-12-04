<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// `categories`: closed catalog of five fixed categories (data-model §2).
// The API neither creates nor deletes it: it is seeded by this migration (Art. V and VI).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('code', 20);                    // stable English key
            $table->string('name', 40);                    // user-facing name, in Spanish

            $table->unique('code', 'categories_code_unique');
        });

        // Seed: five rows in this order. The `name` is the one a loan line
        // freezes (data-model §6). `code` in English, `name` in Spanish (Art. XI).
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
