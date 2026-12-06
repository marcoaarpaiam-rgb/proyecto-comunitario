<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notificacion', function (Blueprint $table) {
            if (!Schema::hasColumn('notificacion', 'not_url')) {
                $table->string('not_url', 255)->nullable()->after('not_mensaje');
            }
            if (!Schema::hasColumn('notificacion', 'not_tipo')) {
                $table->string('not_tipo', 30)->default('info')->after('not_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('notificacion', function (Blueprint $table) {
            $cols = array_filter(['not_url', 'not_tipo'], fn($c) => Schema::hasColumn('notificacion', $c));
            if ($cols) $table->dropColumn($cols);
        });
    }
};
