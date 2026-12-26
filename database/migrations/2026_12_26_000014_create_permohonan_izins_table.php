<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permohonan_izins', function (Blueprint $table) {
            $table->char('uid', 36)->primary();
            $table->string('nomer_induk', 50)->index();
            $table->string('nama_user', 150);
            $table->date('izin_tanggal')->index();
            $table->enum('jenis_izin', ['Izin', 'Sakit', 'Dispensasi'])->default('Izin');
            $table->text('keterangan')->nullable();
            $table->string('lampiran')->nullable();
            $table->char('approver_uid', 36)->nullable();
            $table->string('approver_name', 150)->nullable();
            $table->enum('status_approval', ['Pending', 'Disetujui', 'Ditolak'])->default('Pending');
            $table->dateTime('approved_at')->nullable();
            $table->text('reject_reason')->nullable();
            $table->timestamps();
            $table->boolean('is_delete')->default(false)->index();

            $table->foreign('nomer_induk')->references('nomer_induk')->on('master_users');
            $table->foreign('approver_uid')->references('uid')->on('master_users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permohonan_izins');
    }
};
