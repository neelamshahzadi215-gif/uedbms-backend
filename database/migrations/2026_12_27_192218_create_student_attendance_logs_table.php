<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('student_attendance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_roll_slip_id')
                ->constrained('student_roll_slips')
                ->cascadeOnDelete();
            $table->unsignedBigInteger('exam_center_id')->index();
            $table->unsignedBigInteger('invigilator_user_id')->index();
            $table->string('verification_method', 20);
            $table->timestamp('marked_at');
            $table->timestamps();

            $table->unique(['student_roll_slip_id', 'exam_center_id'], 'uq_slip_center_attendance');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_attendance_logs');
    }
};
