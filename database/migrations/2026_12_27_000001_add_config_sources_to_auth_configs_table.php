<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('auth_configs', function (Blueprint $table) {
            if (! Schema::hasColumn('auth_configs', 'minio_source')) {
                $table->string('minio_source', 10)->default('env')->after('jam_pulang_mulai');
            }
            if (! Schema::hasColumn('auth_configs', 'mail_source')) {
                $table->string('mail_source', 10)->default('env')->after('minio_use_path_style');
            }
        });
    }

    public function down(): void
    {
        Schema::table('auth_configs', function (Blueprint $table) {
            $cols = array_filter(['minio_source', 'mail_source'], fn ($c) => Schema::hasColumn('auth_configs', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
