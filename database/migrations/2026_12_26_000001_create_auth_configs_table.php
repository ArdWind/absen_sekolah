<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auth_configs', function (Blueprint $table) {
            $table->char('uid', 36)->primary();
            $table->boolean('is_face_active')->default(true);
            $table->boolean('is_qr_active')->default(true);
            $table->boolean('is_finger_active')->default(false);
            $table->boolean('is_emoney_active')->default(false);
            $table->boolean('is_notif_email')->default(false);
            $table->boolean('is_notif_wa')->default(false);
            $table->string('wa_api_url')->nullable();
            $table->text('wa_api_token')->nullable();
            $table->string('kiosk_pin', 12)->default('123456');
            $table->time('jam_masuk_batas')->default('07:15:00');
            $table->time('jam_pulang_mulai')->default('12:00:00');
            $table->string('minio_endpoint')->nullable();
            $table->string('minio_region', 64)->default('us-east-1');
            $table->string('minio_bucket', 100)->default('absensi-kiosk');
            $table->string('minio_access_key')->nullable();
            $table->text('minio_secret_key')->nullable();
            $table->boolean('minio_use_path_style')->default(true);
            $table->string('mail_host')->nullable();
            $table->integer('mail_port')->default(1025);
            $table->string('mail_username')->nullable();
            $table->text('mail_password')->nullable();
            $table->string('mail_encryption', 20)->nullable();
            $table->string('mail_from_address')->nullable();
            $table->string('mail_from_name')->nullable();
            $table->boolean('is_maintenance')->default(false);
            $table->text('maintenance_message')->nullable();
            $table->timestamps();
            $table->boolean('is_delete')->default(false)->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auth_configs');
    }
};
