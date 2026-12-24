<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('pack_size')->nullable();
            $table->decimal('pack_price', 12, 2)->nullable();
        });
        Schema::table('sale_items', function (Blueprint $table) {
            $table->unsignedInteger('units_per_item')->default(1);
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', fn (Blueprint $table) => $table->dropColumn('units_per_item'));
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['pack_size', 'pack_price']));
    }
};
