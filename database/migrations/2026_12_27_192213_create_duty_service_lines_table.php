<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('duty_service_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('duty_order_id')->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('service_code', 40);
            $table->string('description');
            $table->decimal('units', 8, 2)->default(1);
            $table->decimal('rate', 12, 2);
            $table->decimal('amount', 12, 2);
            $table->string('verification_status', 20)->default('pending');
            $table->unsignedBigInteger('remuneration_bill_id')->nullable()->index();
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();

            $table->index(['duty_order_id', 'verification_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('duty_service_lines');
    }
};
