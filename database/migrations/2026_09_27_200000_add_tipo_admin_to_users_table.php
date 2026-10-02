<?php
// database/migrations/2026_09_27_200000_add_tipo_admin_to_users_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Agrega tipo_admin para diferenciar admins de RedUT vs. personal universitario (C4).
     * null = no aplica (no es admin), 'redut' = equipo RedUT, 'universidad' = personal UTC
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('tipo_admin', ['redut', 'universidad'])
                  ->nullable()
                  ->default(null)
                  ->after('rol_id')
                  ->comment('Subtipo de admin: redut (equipo) o universidad (personal UTC). null para no-admins.');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('tipo_admin');
        });
    }
};
