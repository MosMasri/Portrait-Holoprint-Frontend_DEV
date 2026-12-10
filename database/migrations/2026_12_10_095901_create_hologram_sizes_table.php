<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('hologram_sizes', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('width_cm');
            $table->unsignedSmallInteger('height_cm');
            $table->unsignedInteger('price_in_cents');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_available')->default(true);
            $table->timestamps();
        });

        DB::table('hologram_sizes')->insert([
            ['width_cm' => 20, 'height_cm' => 35, 'price_in_cents' => 380000, 'sort_order' => 1, 'is_available' => true, 'created_at' => now(), 'updated_at' => now()],
            ['width_cm' => 30, 'height_cm' => 40, 'price_in_cents' => 490000, 'sort_order' => 2, 'is_available' => true, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hologram_sizes');
    }
};
