<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// `loan_lines`: líneas del préstamo (data-model §7). Cada línea presta UNA unidad y CONGELA
// nombre, referencia y nombre de categoría del instante del préstamo (RN-4, ADR-004).
// No hay columna de estado ni de días de retraso: se calculan (Art. VII).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_lines', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('loan_id');
            $table->unsignedBigInteger('equipment_id');          // referencia viva, para devolver unidades
            $table->string('equipment_name', 120);               // CONGELADO
            $table->string('equipment_reference', 40);           // CONGELADA
            $table->string('category_name', 40);                 // CONGELADO
            $table->timestampTz('due_at');                       // = loaned_at + 3 días (RN-2, CA-06.6)
            $table->timestampTz('returned_at')->nullable();      // null = sin devolver; con fecha = devuelta

            $table->foreign('loan_id', 'loan_lines_loan_fk')
                ->references('id')->on('loans');
            $table->foreign('equipment_id', 'loan_lines_equipment_fk')
                ->references('id')->on('equipment');

            // No se repite el mismo equipo en un préstamo (CA-06.2, data-model §9).
            $table->unique(['loan_id', 'equipment_id'], 'loan_lines_loan_equipment_unique');
        });

        // Vencidos y conteo de "sin devolver": índice parcial sobre las líneas abiertas (HU-09, data-model §9).
        DB::statement('CREATE INDEX loan_lines_open_idx ON loan_lines (due_at) WHERE returned_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_lines');
    }
};
