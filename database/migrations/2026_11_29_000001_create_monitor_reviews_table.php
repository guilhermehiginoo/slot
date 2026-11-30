<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('monitor_reviews', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('class_monitor_id')->constrained('class_monitor')->cascadeOnDelete();
            $table->char('month', 7);
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->index(['class_monitor_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitor_reviews');
    }
};
