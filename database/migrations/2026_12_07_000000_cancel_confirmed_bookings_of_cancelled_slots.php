<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class () extends Migration {
    public function up(): void
    {
        DB::table('bookings')
            ->where('status', 'confirmed')
            ->whereIn('slot_id', DB::table('slots')->whereNotNull('cancelled_at')->select('id'))
            ->update(['status' => 'cancelled', 'updated_at' => now()]);
    }

    public function down(): void
    {
    }
};
