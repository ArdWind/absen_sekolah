<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_groups', function (Blueprint $table) {
            $table->char('uid', 36)->primary();
            $table->string('user_group', 100);
            $table->boolean('is_admin_group')->default(false);
            $table->boolean('is_device_group')->default(false);
            $table->timestamps();
            $table->boolean('is_delete')->default(false)->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_groups');
    }
};
