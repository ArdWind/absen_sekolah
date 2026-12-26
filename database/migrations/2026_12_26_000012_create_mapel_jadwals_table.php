<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mapel_jadwals', function (Blueprint $table) {
            $table->char('uid', 36)->primary();
            $table->char('mapel_uid', 36);
            $table->char('pic_guru_uid', 36);
            $table->enum('hari', ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->timestamps();
            $table->boolean('is_delete')->default(false)->index();

            $table->foreign('mapel_uid')->references('uid')->on('mapels');
            $table->foreign('pic_guru_uid')->references('uid')->on('master_users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mapel_jadwals');
    }
};
