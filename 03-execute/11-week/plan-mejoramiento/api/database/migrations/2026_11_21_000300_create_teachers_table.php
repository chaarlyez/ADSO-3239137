<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// `teachers`: teachers (data-model §4). A teacher is data, not a user, and is NOT deleted
// (CA-05.3, RN-5): there is neither logical nor physical deletion.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teachers', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name', 120);                          // trimmed
            $table->string('document', 30);                       // identity document, trimmed
            $table->timestampTz('created_at')->useCurrent();

            $table->unique('document', 'teachers_document_unique'); // unique document (CA-05.1)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teachers');
    }
};
