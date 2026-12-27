<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('device_configs', function (Blueprint $table) {
            $table->char('uid', 36)->primary();
            $table->char('master_user_uid', 36)->unique();
            $table->string('kiosk_pin', 12)->nullable();
            $table->time('jam_masuk_batas')->nullable();
            $table->time('jam_pulang_mulai')->nullable();
            $table->boolean('is_face_active')->nullable();
            $table->boolean('is_qr_active')->nullable();
            $table->boolean('is_emoney_active')->nullable();
            $table->timestamps();
            $table->boolean('is_delete')->default(false)->index();

            $table->foreign('master_user_uid')->references('uid')->on('master_users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_configs');
    }
};
