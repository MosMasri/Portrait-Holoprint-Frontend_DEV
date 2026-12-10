<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hologram orders now live in their own table, so the columns on the portrait orders are moved there.
     */
    public function up(): void
    {
        DB::table('orders')->whereNotNull('hologram_ordered_at')->orderBy('id')->get()->each(function (object $order): void {
            DB::table('hologram_orders')->insert([
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'hologram_size_id' => $order->hologram_size_id,
                'size_name' => $order->hologram_size_name,
                'price_in_cents' => $order->hologram_price_in_cents,
                'name' => $order->name,
                'email' => $order->email,
                'phone' => $order->phone,
                'address_line' => $order->address_line,
                'postal_code' => $order->postal_code,
                'city' => $order->city,
                'status' => 'awaiting_payment',
                'created_at' => $order->hologram_ordered_at,
                'updated_at' => $order->hologram_ordered_at,
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('hologram_size_id');
            $table->dropColumn([
                'hologram_size_name',
                'hologram_price_in_cents',
                'phone',
                'address_line',
                'postal_code',
                'city',
                'hologram_ordered_at',
            ]);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('hologram_size_id')->nullable()->after('api_response')->constrained()->nullOnDelete();
            $table->string('hologram_size_name')->nullable()->after('hologram_size_id');
            $table->unsignedInteger('hologram_price_in_cents')->nullable()->after('hologram_size_name');
            $table->string('phone')->nullable()->after('hologram_price_in_cents');
            $table->string('address_line')->nullable()->after('phone');
            $table->string('postal_code')->nullable()->after('address_line');
            $table->string('city')->nullable()->after('postal_code');
            $table->timestamp('hologram_ordered_at')->nullable()->after('city');
        });
    }
};
