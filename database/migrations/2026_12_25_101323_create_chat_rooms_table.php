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
        Schema::create('chat_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('partner_profile_id')->constrained('partner_profiles')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['customer_id', 'partner_profile_id']);
        });

        Schema::table('chat_messages', function (Blueprint $table) {
            $table->foreignId('chat_room_id')->nullable()->after('order_id')->constrained()->cascadeOnDelete();
            $table->index(['chat_room_id', 'created_at']);
        });

        $pairs = DB::table('orders')
            ->whereIn('status', ['awaiting_payment', 'processing', 'completed'])
            ->select(['user_id', 'partner_profile_id'])
            ->distinct()
            ->get();

        foreach ($pairs as $pair) {
            $roomId = DB::table('chat_rooms')->insertGetId([
                'customer_id' => $pair->user_id,
                'partner_profile_id' => $pair->partner_profile_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $orderIds = DB::table('orders')
                ->where('user_id', $pair->user_id)
                ->where('partner_profile_id', $pair->partner_profile_id)
                ->pluck('id');

            DB::table('chat_messages')
                ->whereIn('order_id', $orderIds)
                ->update(['chat_room_id' => $roomId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('chat_room_id');
        });
        Schema::dropIfExists('chat_rooms');
    }
};
