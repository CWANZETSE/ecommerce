<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipping_points', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('courier', 100);
            $table->string('region', 150);
            $table->string('center', 150);
            $table->string('street', 255);
            $table->string('direction_tip', 255)->nullable();

            $table->decimal('fee', 12, 2)->default(0.00);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['courier', 'region']);
            $table->index(['region', 'center']);
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_points');
    }
};
