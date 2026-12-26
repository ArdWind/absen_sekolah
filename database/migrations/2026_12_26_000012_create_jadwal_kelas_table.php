<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_kelas', function (Blueprint $table) {
            $table->char('uid', 36)->primary();
            $table->char('kelas_uid', 36);
            $table->enum('hari', ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']);
            $table->string('jam_ke', 20)->nullable();
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->enum('tipe', ['Pelajaran', 'Istirahat', 'Pembiasaan'])->default('Pelajaran');
            $table->char('mapel_uid', 36)->nullable();
            $table->string('keterangan', 150)->nullable();
            $table->timestamps();
            $table->boolean('is_delete')->default(false)->index();

            $table->foreign('kelas_uid')->references('uid')->on('kelas')->cascadeOnDelete();
            $table->foreign('mapel_uid')->references('uid')->on('mapels')->nullOnDelete();
            $table->index(['kelas_uid', 'hari', 'jam_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_kelas');
    }
};
