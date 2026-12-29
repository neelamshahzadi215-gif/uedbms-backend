<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('student_roll_slips', function (Blueprint $table) {
            $table->id();
            $table->string('roll_number', 50)->unique();
            $table->string('student_name', 150);
            $table->unsignedBigInteger('exam_center_id')->index();
            $table->unsignedBigInteger('exam_session_id')->nullable()->index();
            $table->string('qr_hash', 64)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_roll_slips');
    }
};
