<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mapel_kelas', function (Blueprint $table) {
            $table->char('uid', 36)->primary();
            $table->char('mapel_jadwal_uid', 36);
            $table->char('kelas_uid', 36);
            $table->timestamps();
            $table->boolean('is_delete')->default(false)->index();

            $table->foreign('mapel_jadwal_uid')->references('uid')->on('mapel_jadwals');
            $table->foreign('kelas_uid')->references('uid')->on('kelas');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mapel_kelas');
    }
};
