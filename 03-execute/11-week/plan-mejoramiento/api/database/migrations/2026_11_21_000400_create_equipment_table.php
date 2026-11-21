<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// `equipment`: catálogo de equipos (data-model §5). Baja LÓGICA con `deleted_at` (ADR-003).
// No existe marca, año ni número de serie (fuera de alcance, spec §2).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name', 120);                         // recortado
            $table->string('reference', 40);                     // 3–40 [A-Z0-9-], en mayúsculas y recortada
            $table->unsignedBigInteger('category_id');
            $table->integer('total_units');
            $table->integer('available_units');
            $table->string('photo_key', 255)->nullable();        // clave opaca; null sin foto, nunca '' (CA-03.4)
            $table->timestampTz('deleted_at')->nullable();       // null = activo; con fecha = dado de baja
            $table->timestampTz('created_at')->useCurrent();

            $table->foreign('category_id', 'equipment_category_fk')
                ->references('id')->on('categories');

            $table->index('category_id', 'equipment_category_idx'); // filtro por categoría (CA-04.1)
            $table->index('name', 'equipment_name_idx');            // orden y búsqueda por nombre (CA-04.1, RNF-1)
        });

        // Invariantes que impone el motor (Art. VI):
        //  - unidades: 0 ≤ disponibles ≤ total, y total ≥ 1 (RN-1, CA-03.3).
        DB::statement('ALTER TABLE equipment ADD CONSTRAINT equipment_total_units_check CHECK (total_units >= 1)');
        DB::statement('ALTER TABLE equipment ADD CONSTRAINT equipment_available_units_check CHECK (available_units >= 0 AND available_units <= total_units)');
        //  - la foto, si existe, nunca es cadena vacía (CA-03.4).
        DB::statement("ALTER TABLE equipment ADD CONSTRAINT equipment_photo_key_check CHECK (photo_key IS NULL OR photo_key <> '')");
        //  - referencia: 3–40 caracteres del conjunto [A-Z0-9-] (CA-03.2).
        DB::statement("ALTER TABLE equipment ADD CONSTRAINT equipment_reference_format_check CHECK (reference ~ '^[A-Z0-9-]{3,40}$')");

        // Referencia única SOLO entre equipos activos (índice parcial): un equipo dado de baja
        // libera su referencia (CA-03.2, data-model §9). Esta es la pieza que hace convivir la
        // baja lógica con la unicidad.
        DB::statement('CREATE UNIQUE INDEX equipment_reference_active_unique ON equipment (reference) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment');
    }
};
