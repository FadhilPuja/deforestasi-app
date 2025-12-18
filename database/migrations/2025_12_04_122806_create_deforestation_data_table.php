<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deforestation_data', function (Blueprint $table) {
            $table->id();
            $table->string('country', 100)->index();
            $table->integer('year')->index();
            $table->decimal('forest_loss_area_km2', 15, 2)->default(0);
            $table->decimal('co2_emission_mt', 15, 2)->default(0);
            $table->boolean('is_projection')->default(false);
            $table->timestamps();

            $table->index(['country', 'year']);
            $table->index(['year', 'forest_loss_area_km2']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deforestation_data');
    }
};
