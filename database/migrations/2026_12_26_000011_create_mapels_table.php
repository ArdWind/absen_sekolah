<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mapels', function (Blueprint $table) {
            $table->char('uid', 36)->primary();
            $table->string('kode_mapel', 32)->unique();
            $table->enum('jenis', ['Produktif', 'Umum'])->default('Umum');
            $table->string('nama_mapel', 150);
            $table->string('jurusan', 64)->nullable();
            $table->char('guru_uid', 36)->nullable();
            $table->timestamps();
            $table->boolean('is_delete')->default(false)->index();

            $table->foreign('guru_uid')->references('uid')->on('master_users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mapels');
    }
};
