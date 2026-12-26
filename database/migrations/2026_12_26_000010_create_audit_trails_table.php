<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_trails', function (Blueprint $table) {
            $table->char('uid', 36)->primary();
            $table->dateTime('time_stamp')->index();
            $table->string('action', 64)->index();
            $table->string('user_name', 150);
            $table->text('note');
            $table->timestamps();
            $table->boolean('is_delete')->default(false)->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_trails');
    }
};
