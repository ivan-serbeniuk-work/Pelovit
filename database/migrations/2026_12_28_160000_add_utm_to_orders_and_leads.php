<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * UTM-мітки, з якими відвідувач прийшов на сайт: зберігаються разом із
 * замовленням чи заявкою й передаються в KeyCRM.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->json('utm')->nullable()->after('comment');
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->json('utm')->nullable()->after('source');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('utm');
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn('utm');
        });
    }
};
