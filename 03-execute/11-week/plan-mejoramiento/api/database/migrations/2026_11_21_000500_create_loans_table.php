<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// `loans`: cabecera del préstamo (data-model §6). NO se edita ni se borra (CA-06.7, RN-5).
// Su estado (open/overdue/closed) NO es columna: se calcula desde las líneas (Art. VII).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('teacher_id');            // docente del préstamo
            $table->unsignedBigInteger('created_by');            // usuario que lo registró
            $table->timestampTz('loaned_at')->useCurrent();      // instante del préstamo (UTC)

            $table->foreign('teacher_id', 'loans_teacher_fk')
                ->references('id')->on('teachers');
            $table->foreign('created_by', 'loans_created_by_fk')
                ->references('id')->on('users');

            $table->index('loaned_at', 'loans_loaned_at_idx');   // listado y reporte por rango (CA-08.2, HU-10)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
