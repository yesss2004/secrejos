<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('section', 32);
            $table->string('category', 32);
            $table->date('activity_date');
            $table->string('license_plate', 20)->nullable();
            $table->string('vehicle_type', 2)->nullable();
            $table->string('item_name', 160)->nullable();
            $table->text('details')->nullable();
            $table->decimal('liters', 10, 2)->nullable();
            $table->decimal('price', 15, 2)->nullable();
            $table->decimal('annual_tax', 15, 2)->nullable();
            $table->timestamps();

            $table->index(['section', 'category', 'activity_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_records');
    }
};
