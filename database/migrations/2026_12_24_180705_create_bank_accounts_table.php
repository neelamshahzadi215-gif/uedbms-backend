<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('bank_name', 120);
            $table->string('account_title', 150);
            $table->text('iban_encrypted');
            $table->string('iban_last4', 4);
            $table->string('branch_code', 30)->nullable();
            $table->string('branch_name', 150)->nullable();
            $table->boolean('is_verified')->default(false);
            $table->timestamps();

            $table->unique('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bank_accounts');
    }
};
