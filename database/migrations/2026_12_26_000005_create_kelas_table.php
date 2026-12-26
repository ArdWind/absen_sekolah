<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kelas', function (Blueprint $table) {
            $table->char('uid', 36)->primary();
            $table->string('nama_kelas', 30);
            $table->string('jurusan', 50);
            $table->string('wali_kelas', 100)->nullable();
            $table->time('jam_masuk_batas')->default('07:15:00');
            $table->time('jam_pulang_mulai')->default('12:00:00');
            $table->timestamps();
            $table->boolean('is_delete')->default(false)->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kelas');
    }
};
