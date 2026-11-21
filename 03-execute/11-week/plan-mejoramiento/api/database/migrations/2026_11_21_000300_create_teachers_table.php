<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// `teachers`: docentes (data-model §4). Un docente es un dato, no un usuario, y NO se elimina
// (CA-05.3, RN-5): no hay baja ni lógica ni física.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teachers', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name', 120);                          // recortado
            $table->string('document', 30);                       // documento de identidad, recortado
            $table->timestampTz('created_at')->useCurrent();

            $table->unique('document', 'teachers_document_unique'); // documento único (CA-05.1)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teachers');
    }
};
