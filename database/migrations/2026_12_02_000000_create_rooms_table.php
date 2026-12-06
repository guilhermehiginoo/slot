<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table): void {
            $table->id();
            $table->string('building', 100)->index();
            $table->smallInteger('floor');
            $table->string('name', 100);
            $table->string('type')->index();
            $table->unsignedInteger('capacity');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['building', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
