<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// `loans`: loan header (data-model §6). It is NOT edited or deleted (CA-06.7, RN-5).
// Its status (open/overdue/closed) is NOT a column: it is computed from the lines (Art. VII).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loans', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('teacher_id');            // teacher of the loan
            $table->unsignedBigInteger('created_by');            // user who registered it
            $table->timestampTz('loaned_at')->useCurrent();      // instant of the loan (UTC)

            $table->foreign('teacher_id', 'loans_teacher_fk')
                ->references('id')->on('teachers');
            $table->foreign('created_by', 'loans_created_by_fk')
                ->references('id')->on('users');

            $table->index('loaned_at', 'loans_loaned_at_idx');   // listing and report by range (CA-08.2, HU-10)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loans');
    }
};
