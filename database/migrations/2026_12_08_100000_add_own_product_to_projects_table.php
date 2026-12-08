<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Own products were told apart from client work only by what the client
     * field happened to say, spelled two ways. Those two spellings are what
     * mark the current own products, so they seed the new flag.
     */
    private const OWN_PRODUCT_CLIENT_NAMES = ['Thijssen Software', 'Personal project'];

    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->boolean('own_product')->default(false)->after('featured');
        });

        DB::table('projects')
            ->whereIn('client_name', self::OWN_PRODUCT_CLIENT_NAMES)
            ->update(['own_product' => true]);
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('own_product');
        });
    }
};
