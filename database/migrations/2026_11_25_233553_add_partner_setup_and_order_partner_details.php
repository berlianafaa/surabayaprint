<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('partner_profiles', function (Blueprint $table): void {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->json('available_services')->nullable();
            $table->json('service_prices')->nullable();
            $table->json('product_prices')->nullable();
            $table->unsignedBigInteger('shipping_rate_per_km')->nullable();
            $table->string('courier_name')->nullable();
            $table->string('courier_phone', 30)->nullable();
            $table->timestamp('setup_completed_at')->nullable();
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('partner_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->string('delivery_person_name')->nullable();
            $table->string('delivery_person_phone', 30)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropForeign(['partner_profile_id']);
            $table->dropColumn([
                'partner_profile_id',
                'delivery_person_name',
                'delivery_person_phone',
            ]);
        });

        Schema::table('partner_profiles', function (Blueprint $table): void {
            $table->dropColumn([
                'latitude',
                'longitude',
                'available_services',
                'service_prices',
                'product_prices',
                'shipping_rate_per_km',
                'courier_name',
                'courier_phone',
                'setup_completed_at',
            ]);
        });
    }
};
