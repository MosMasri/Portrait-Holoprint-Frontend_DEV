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
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->foreignId('hologram_size_id')->nullable()->after('api_response')->constrained()->nullOnDelete();
            $table->string('hologram_size_name')->nullable()->after('hologram_size_id');
            $table->unsignedInteger('hologram_price_in_cents')->nullable()->after('hologram_size_name');
            $table->string('phone')->nullable()->after('hologram_price_in_cents');
            $table->string('address_line')->nullable()->after('phone');
            $table->string('postal_code')->nullable()->after('address_line');
            $table->string('city')->nullable()->after('postal_code');
            $table->timestamp('hologram_ordered_at')->nullable()->after('city');
        });

        $this->linkExistingOrdersToCustomers();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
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
     * Create a customer for every email address that already placed an order.
     */
    private function linkExistingOrdersToCustomers(): void
    {
        DB::table('orders')->orderBy('id')->get(['id', 'name', 'email'])->each(function (object $order): void {
            $email = mb_strtolower(trim($order->email));

            $customerId = DB::table('customers')->where('email', $email)->value('id')
                ?? DB::table('customers')->insertGetId([
                    'name' => $order->name,
                    'email' => $email,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::table('orders')->where('id', $order->id)->update(['customer_id' => $customerId]);
        });
    }
};
