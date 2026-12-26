<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_accesses', function (Blueprint $table) {
            $table->char('uid', 36)->primary();
            $table->char('user_group_uid', 36);
            $table->char('menu_uid', 36);
            $table->boolean('can_access')->default(false);
            $table->boolean('can_create')->default(false);
            $table->boolean('can_read')->default(false);
            $table->boolean('can_update')->default(false);
            $table->boolean('can_delete')->default(false);
            $table->timestamps();
            $table->boolean('is_delete')->default(false)->index();

            $table->foreign('user_group_uid')->references('uid')->on('user_groups');
            $table->foreign('menu_uid')->references('uid')->on('menus');
            $table->unique(['user_group_uid', 'menu_uid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_accesses');
    }
};
