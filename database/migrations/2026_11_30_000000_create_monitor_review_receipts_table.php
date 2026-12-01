<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class () extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::statement(<<<'SQL'
                create table monitor_review_receipts (
                    user_id integer not null references users (id) on delete cascade,
                    class_monitor_id integer not null references class_monitor (id) on delete cascade,
                    month varchar(7) not null,
                    primary key (user_id, class_monitor_id, month)
                ) without rowid
                SQL);

            return;
        }

        Schema::create('monitor_review_receipts', function (Blueprint $table): void {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_monitor_id')->constrained('class_monitor')->cascadeOnDelete();
            $table->string('month', 7);
            $table->primary(['user_id', 'class_monitor_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitor_review_receipts');
    }
};
