<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// `loan_lines`: loan lines (data-model §7). Each line lends ONE unit and FREEZES the
// name, reference and category name at the instant of the loan (RN-4, ADR-004).
// There is no status or days-late column: they are computed (Art. VII).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_lines', function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('loan_id');
            $table->unsignedBigInteger('equipment_id');          // live reference, to return units
            $table->string('equipment_name', 120);               // FROZEN
            $table->string('equipment_reference', 40);           // FROZEN
            $table->string('category_name', 40);                 // FROZEN
            $table->timestampTz('due_at');                       // = loaned_at + 3 days (RN-2, CA-06.6)
            $table->timestampTz('returned_at')->nullable();      // null = not returned; with a date = returned

            $table->foreign('loan_id', 'loan_lines_loan_fk')
                ->references('id')->on('loans');
            $table->foreign('equipment_id', 'loan_lines_equipment_fk')
                ->references('id')->on('equipment');

            // The same equipment is not repeated within a loan (CA-06.2, data-model §9).
            $table->unique(['loan_id', 'equipment_id'], 'loan_lines_loan_equipment_unique');
        });

        // Overdue items and "unreturned" count: partial index over the open lines (HU-09, data-model §9).
        DB::statement('CREATE INDEX loan_lines_open_idx ON loan_lines (due_at) WHERE returned_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_lines');
    }
};
