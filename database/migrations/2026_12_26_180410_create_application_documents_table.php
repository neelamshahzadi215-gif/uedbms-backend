<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('duty_application_id')->constrained('duty_applications')->cascadeOnDelete();
            $table->string('document_type', 30)->default('noc'); // noc, proforma
            $table->string('disk', 30)->default('local');
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 80);
            $table->unsignedInteger('file_size_bytes');
            $table->string('sha256_hash', 64);
            $table->boolean('exif_stripped')->default(true);
            $table->timestamp('uploaded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_documents');
    }
};