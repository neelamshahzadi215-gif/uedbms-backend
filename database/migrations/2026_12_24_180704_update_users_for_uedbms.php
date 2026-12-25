<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('cnic_encrypted')->nullable()->after('name');
            $table->string('cnic_hash', 64)->nullable()->unique()->after('cnic_encrypted');
            $table->string('phone', 25)->nullable()->unique()->after('email');
            $table->string('bps_scale', 10)->nullable()->after('password');
            $table->string('designation', 120)->nullable()->after('bps_scale');
            $table->string('college_name', 180)->nullable()->after('designation');
            $table->string('profile_photo_path')->nullable()->after('college_name');
            $table->string('google_id')->nullable()->unique()->after('profile_photo_path');
            $table->timestamp('phone_verified_at')->nullable()->after('email_verified_at');
            $table->unsignedTinyInteger('profile_completeness')->default(0)->after('phone_verified_at');
            $table->string('fcm_token')->nullable()->after('profile_completeness');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'cnic_encrypted', 'cnic_hash', 'phone', 'bps_scale',
                'designation', 'college_name', 'profile_photo_path',
                'google_id', 'phone_verified_at', 'profile_completeness', 'fcm_token',
            ]);
        });
    }
};
