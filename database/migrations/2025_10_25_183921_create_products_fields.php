<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('tblProductData', function (Blueprint $table) {
            $table->decimal('decPrice', 10, 2)->after('strProductDesc');
            $table->unsignedInteger('intStockLevel')->default(0)->after('decPrice');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down()
    {
        Schema::table('tblProductData', function (Blueprint $table) {
            $table->dropColumn(['decPrice', 'intStockLevel']);
        });
    }
};
