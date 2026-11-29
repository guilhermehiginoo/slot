<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('class_monitor_replacement', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('class_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('appointed_by')->constrained('users');
            $table->timestamp('appointed_at');
            $table->timestamp('removed_at')->nullable();
            $table->unique(['class_group_id', 'user_id']);
            $table->index(['user_id', 'removed_at']);
        });

        $columns = ['class_group_id', 'user_id', 'appointed_by', 'appointed_at'];
        DB::table('class_monitor_replacement')->insertUsing($columns, DB::table('class_monitor')->select($columns));
        Schema::drop('class_monitor');
        Schema::rename('class_monitor_replacement', 'class_monitor');
    }

    public function down(): void
    {
        Schema::create('class_monitor_legacy', function (Blueprint $table): void {
            $table->foreignId('class_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('appointed_by')->constrained('users');
            $table->timestamp('appointed_at');
            $table->primary(['class_group_id', 'user_id']);
            $table->index('user_id');
        });

        $columns = ['class_group_id', 'user_id', 'appointed_by', 'appointed_at'];
        DB::table('class_monitor_legacy')->insertUsing($columns, DB::table('class_monitor')->whereNull('removed_at')->select($columns));
        Schema::drop('class_monitor');
        Schema::rename('class_monitor_legacy', 'class_monitor');
    }
};
