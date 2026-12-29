<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('cheque_disbursements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('remuneration_bill_id')
                ->constrained('remuneration_bills')
                ->cascadeOnDelete();
            $table->string('cheque_number', 60)->unique();
            $table->string('bank_name', 120);
            $table->decimal('amount', 12, 2);
            $table->string('status', 20)->default('issued');
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('disbursed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cheque_disbursements');
    }
};
