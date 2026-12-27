<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_absensi', function (Blueprint $table) {
            $table->char('uid', 36)->primary();
            $table->string('nomer_induk', 50)->index();
            $table->enum('absen_via', ['face', 'qr', 'face_qr', 'fingerprint', 'emoney', 'manual'])->default('face');
            $table->date('tanggal')->index();
            $table->time('jam_masuk')->nullable();
            $table->time('jam_keluar')->nullable();
            $table->enum('status', ['Hadir', 'Terlambat', 'Izin', 'Sakit', 'Dispensasi', 'Alfa'])->default('Hadir');
            $table->dateTime('time_stamp')->index();
            $table->string('keterangan')->nullable();
            $table->timestamps();
            $table->boolean('is_delete')->default(false)->index();

            $table->foreign('nomer_induk')->references('nomer_induk')->on('master_users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_absensi');
    }
};
