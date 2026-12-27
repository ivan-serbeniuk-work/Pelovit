<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Три короткі блоки картки товару з таблиці маркетолога: характеристики,
 * спосіб застосування і склад. Це простий текст (рядок = пункт), а не HTML:
 * довгий опис лишається в description, повна інструкція — в instruction.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->text('characteristics')->nullable()->after('instruction');
            $table->text('usage')->nullable()->after('characteristics');
            $table->text('composition')->nullable()->after('usage');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['characteristics', 'usage', 'composition']);
        });
    }
};
