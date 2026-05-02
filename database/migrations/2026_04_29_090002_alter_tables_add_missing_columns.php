<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Adds missing columns to existing tables that were already migrated.
     * - notifications: añadir columna 'titulo'
     * - blocked_ips: añadir columna 'origen' + hacer blocked_by nullable
     * - failed_login_attempts: añadir columnas que faltaban (email, ip_address, etc.)
     */
    public function up(): void
    {
        // ─── notifications: añadir titulo ───────────────────────────────────────
        if (!Schema::hasColumn('notifications', 'titulo')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->string('titulo')->nullable()->after('tipo');
            });
        }

        // ─── blocked_ips: añadir origen ─────────────────────────────────────────
        if (!Schema::hasColumn('blocked_ips', 'origen')) {
            Schema::table('blocked_ips', function (Blueprint $table) {
                $table->enum('origen', ['manual', 'automatico'])->default('manual')->after('tipo');
            });
        }

        // Hacer blocked_by nullable (para bloqueos automáticos del sistema)
        Schema::table('blocked_ips', function (Blueprint $table) {
            $table->foreignId('blocked_by')->nullable()->change();
        });

        // ─── failed_login_attempts: añadir columnas faltantes ──────────────────
        if (!Schema::hasColumn('failed_login_attempts', 'email')) {
            Schema::table('failed_login_attempts', function (Blueprint $table) {
                $table->string('email')->after('id')->index();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete()->after('email');
                $table->string('ip_address', 45)->after('user_id')->index();
                $table->text('user_agent')->nullable()->after('ip_address');
                $table->string('razon', 100)->nullable()->after('user_agent');
                $table->timestamp('created_at')->useCurrent()->nullable()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('notifications', 'titulo')) {
            Schema::table('notifications', function (Blueprint $table) {
                $table->dropColumn('titulo');
            });
        }

        if (Schema::hasColumn('blocked_ips', 'origen')) {
            Schema::table('blocked_ips', function (Blueprint $table) {
                $table->dropColumn('origen');
            });
        }
    }
};
