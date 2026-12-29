<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('duty_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('duty_application_id')->constrained('duty_applications')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('exam_session_id')->constrained('exam_sessions')->cascadeOnDelete();
            $table->foreignId('exam_center_id')->constrained('exam_centers')->cascadeOnDelete();
            $table->string('order_number', 50)->unique();
            $table->string('duty_role', 100);
            $table->date('reporting_date');
            $table->date('duty_start_date');
            $table->date('duty_end_date');
            $table->string('reporting_time', 30)->default('08:00 AM');
            $table->string('qr_token', 100)->unique();
            $table->string('pdf_path')->nullable();
            $table->string('status', 30)->default('issued'); // issued, active, completed, cancelled
            $table->timestamp('issued_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('duty_orders');
    }
};