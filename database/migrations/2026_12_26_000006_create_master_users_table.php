<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_users', function (Blueprint $table) {
            $table->char('uid', 36)->primary();
            $table->char('user_group_uid', 36);
            $table->char('kelas_uid', 36)->nullable();
            $table->string('nomer_induk', 50)->unique();
            $table->string('nama_lengkap', 150);
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable();
            $table->string('password');
            $table->string('id_face', 64)->nullable();
            $table->string('id_qr', 100)->unique();
            $table->string('id_finger', 64)->nullable();
            $table->string('id_emoney', 100)->nullable()->unique();
            $table->string('notif_mail', 150)->nullable();
            $table->string('notif_wa', 30)->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->boolean('is_delete')->default(false)->index();

            $table->foreign('user_group_uid')->references('uid')->on('user_groups');
            $table->foreign('kelas_uid')->references('uid')->on('kelas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_users');
    }
};
