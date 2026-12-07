<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('asset_records', function (Blueprint $table) {
            $table->string('vehicle_brand', 100)->nullable();
            $table->date('five_year_tax_due_date')->nullable();
            $table->decimal('five_year_tax_cost', 15, 2)->nullable();
            $table->date('annual_tax_due_date')->nullable();
            $table->decimal('annual_tax_cost', 15, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('asset_records', function (Blueprint $table) {
            $table->dropColumn([
                'vehicle_brand',
                'five_year_tax_due_date',
                'five_year_tax_cost',
                'annual_tax_due_date',
                'annual_tax_cost',
            ]);
        });
    }
};
