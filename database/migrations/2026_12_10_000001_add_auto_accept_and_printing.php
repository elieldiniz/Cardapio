<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurant_order_settings', function (Blueprint $table) {
            $table->boolean('auto_accept')->default(false)->after('accepts_when_closed');
            $table->boolean('auto_print')->default(false)->after('auto_accept');
            // Only orders accepted after this moment are printed: turning printing on never dumps the history.
            $table->timestamp('auto_print_since')->nullable()->after('auto_print');
            $table->unsignedTinyInteger('print_copies')->default(1)->after('auto_print_since');
            $table->string('print_layout', 10)->default('completa')->after('print_copies');
            $table->string('print_station_token', 64)->nullable()->unique()->after('print_layout');
            $table->timestamp('print_station_seen_at')->nullable()->after('print_station_token');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('printed_at')->nullable();
            $table->unsignedSmallInteger('print_count')->default(0);
            $table->timestamp('print_claimed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['printed_at', 'print_count', 'print_claimed_at']));
        Schema::table('restaurant_order_settings', function (Blueprint $table) {
            $table->dropUnique(['print_station_token']);
            $table->dropColumn(['auto_accept', 'auto_print', 'auto_print_since', 'print_copies', 'print_layout', 'print_station_token', 'print_station_seen_at']);
        });
    }
};
