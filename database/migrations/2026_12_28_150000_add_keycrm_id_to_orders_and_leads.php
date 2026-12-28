<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * id запису в KeyCRM: позначає, що замовлення чи заявку вже передано,
 * і не дає відправити їх удруге.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('keycrm_id')->nullable()->after('payment_id');
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->unsignedBigInteger('keycrm_id')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('keycrm_id');
        });

        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn('keycrm_id');
        });
    }
};
