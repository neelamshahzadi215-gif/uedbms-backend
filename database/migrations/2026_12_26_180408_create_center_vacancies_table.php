<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('center_vacancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_center_id')->constrained('exam_centers')->cascadeOnDelete();
            $table->string('role_title', 100); // e.g. Superintendent, Deputy Superintendent, Invigilator
            $table->string('role_code', 30);   // SUPT, DEP_SUPT, INVIG
            $table->unsignedTinyInteger('min_bps'); // e.g. 17
            $table->unsignedTinyInteger('max_bps'); // e.g. 19
            $table->unsignedInteger('total_slots')->default(0);
            $table->unsignedInteger('filled_slots')->default(0);
            $table->decimal('daily_rate', 10, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('center_vacancies');
    }
};