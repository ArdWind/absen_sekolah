<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table) {
            $table->char('uid', 36)->primary();
            $table->string('menu_code', 64)->unique();
            $table->string('menu_name', 100);
            $table->string('menu_group', 64)->nullable();
            $table->string('route_name', 120)->nullable();
            $table->string('custom_url', 255)->nullable();
            $table->string('icon', 64)->nullable();
            $table->integer('menu_order')->default(0);
            $table->timestamps();
            $table->boolean('is_delete')->default(false)->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
