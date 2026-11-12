<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Videos cortos en publicaciones (máximo 15 segundos).
 * La columna `tiene_video` ya existía; aquí se agregan la ruta del archivo,
 * su duración y su tamaño.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            if (!Schema::hasColumn('posts', 'video_url')) {
                $table->string('video_url')->nullable()->after('tiene_video');
            }
            if (!Schema::hasColumn('posts', 'video_duracion')) {
                $table->decimal('video_duracion', 5, 2)->nullable()->after('video_url');
            }
            if (!Schema::hasColumn('posts', 'video_tamano_mb')) {
                $table->decimal('video_tamano_mb', 6, 2)->nullable()->after('video_duracion');
            }
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            foreach (['video_tamano_mb', 'video_duracion', 'video_url'] as $col) {
                if (Schema::hasColumn('posts', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
