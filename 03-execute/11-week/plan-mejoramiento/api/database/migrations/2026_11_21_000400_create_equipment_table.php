<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// `equipment`: equipment catalog (data-model §5). LOGICAL deletion with `deleted_at` (ADR-003).
// There is no brand, year or serial number (out of scope, spec §2).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name', 120);                         // trimmed
            $table->string('reference', 40);                     // 3–40 [A-Z0-9-], uppercase and trimmed
            $table->unsignedBigInteger('category_id');
            $table->integer('total_units');
            $table->integer('available_units');
            $table->string('photo_key', 255)->nullable();        // opaque key; null with no photo, never '' (CA-03.4)
            $table->timestampTz('deleted_at')->nullable();       // null = active; with a date = retired
            $table->timestampTz('created_at')->useCurrent();

            $table->foreign('category_id', 'equipment_category_fk')
                ->references('id')->on('categories');

            $table->index('category_id', 'equipment_category_idx'); // filter by category (CA-04.1)
            $table->index('name', 'equipment_name_idx');            // order and search by name (CA-04.1, RNF-1)
        });

        // Invariants enforced by the engine (Art. VI):
        //  - units: 0 ≤ available ≤ total, and total ≥ 1 (RN-1, CA-03.3).
        DB::statement('ALTER TABLE equipment ADD CONSTRAINT equipment_total_units_check CHECK (total_units >= 1)');
        DB::statement('ALTER TABLE equipment ADD CONSTRAINT equipment_available_units_check CHECK (available_units >= 0 AND available_units <= total_units)');
        //  - the photo, if present, is never an empty string (CA-03.4).
        DB::statement("ALTER TABLE equipment ADD CONSTRAINT equipment_photo_key_check CHECK (photo_key IS NULL OR photo_key <> '')");
        //  - reference: 3–40 characters from the set [A-Z0-9-] (CA-03.2).
        DB::statement("ALTER TABLE equipment ADD CONSTRAINT equipment_reference_format_check CHECK (reference ~ '^[A-Z0-9-]{3,40}$')");

        // Reference unique ONLY among active equipment (partial index): a retired item
        // frees its reference (CA-03.2, data-model §9). This is the piece that lets logical
        // deletion coexist with uniqueness.
        DB::statement('CREATE UNIQUE INDEX equipment_reference_active_unique ON equipment (reference) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment');
    }
};
