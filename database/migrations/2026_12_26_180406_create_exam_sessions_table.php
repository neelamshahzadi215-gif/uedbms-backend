<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('code', 50)->unique();
            $table->string('academic_year', 20);
            $table->string('exam_type', 50)->default('Annual'); // Annual, Supplementary, Semester
            $table->date('start_date');
            $table->date('end_date');
            $table->date('application_deadline');
            $table->string('status', 30)->default('draft'); // draft, published, ongoing, completed
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_sessions');
    }
};