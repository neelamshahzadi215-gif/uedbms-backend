<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('duty_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('exam_session_id')->constrained('exam_sessions')->cascadeOnDelete();
            $table->foreignId('exam_center_id')->constrained('exam_centers')->cascadeOnDelete();
            $table->foreignId('center_vacancy_id')->constrained('center_vacancies')->cascadeOnDelete();
            $table->string('application_no', 40)->unique();
            $table->json('snapshot_json'); // Immutable profile snapshot at apply time (FR-024)
            $table->string('status', 30)->default('noc_draft'); // noc_draft, noc_submitted, under_scrutiny, noc_rejected, order_issued
            $table->text('rejection_reason')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'center_vacancy_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('duty_applications');
    }
};