<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('remuneration_bills', function (Blueprint $table) {
            $table->id();
            $table->string('bill_number', 50)->unique();
            $table->unsignedBigInteger('duty_order_id')->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->decimal('gross_amount', 12, 2);
            $table->decimal('tax_rate', 5, 4);
            $table->decimal('withholding_tax', 12, 2);
            $table->decimal('net_payable', 12, 2);
            $table->string('status', 20)->default('submitted')->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('remuneration_bills');
    }
};
