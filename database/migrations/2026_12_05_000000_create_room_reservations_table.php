<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('room_reservations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('purpose', 255)->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'cancelled_at', 'starts_at', 'ends_at'], 'room_reservations_conflict_idx');
            $table->index(['user_id', 'cancelled_at', 'starts_at'], 'room_reservations_owner_agenda_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_reservations');
    }
};
