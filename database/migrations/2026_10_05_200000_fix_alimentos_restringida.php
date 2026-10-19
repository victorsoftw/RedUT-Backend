<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Asegurar que Alimentos y Bebidas (id=1) tenga restringida=true
        DB::table('marketplace_categories')
            ->where('id', 1)
            ->update(['restringida' => 1]);
    }

    public function down(): void
    {
        DB::table('marketplace_categories')
            ->where('id', 1)
            ->update(['restringida' => 0]);
    }
};
