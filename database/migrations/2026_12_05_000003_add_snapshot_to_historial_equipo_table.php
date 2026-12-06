<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('historial_equipo', function (Blueprint $table) {
            if (!Schema::hasColumn('historial_equipo', 'heq_snapshot')) {
                $table->json('heq_snapshot')->nullable()->after('heq_motivo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('historial_equipo', function (Blueprint $table) {
            if (Schema::hasColumn('historial_equipo', 'heq_snapshot')) {
                $table->dropColumn('heq_snapshot');
            }
        });
    }
};
