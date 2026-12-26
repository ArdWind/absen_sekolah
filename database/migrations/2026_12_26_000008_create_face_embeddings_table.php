<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('face_embeddings', function (Blueprint $table) {
            $table->char('uid', 36)->primary();
            $table->char('master_user_uid', 36);
            $table->longText('embedding_vector');
            $table->timestamps();
            $table->boolean('is_delete')->default(false)->index();

            $table->foreign('master_user_uid')->references('uid')->on('master_users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('face_embeddings');
    }
};
