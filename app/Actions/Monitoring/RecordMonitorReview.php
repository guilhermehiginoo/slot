<?php

namespace App\Actions\Monitoring;

use App\Models\{ClassMonitor, MonitorReview, Slot, User};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordMonitorReview
{
    /**
     * @throws ValidationException
     */
    public function handle(User $student, ClassMonitor $classMonitor, int $rating, ?string $comment): MonitorReview
    {
        $month = CarbonImmutable::now(Slot::TIMEZONE)->format('Y-m');

        $hasReceipt = DB::table('monitor_review_receipts')
            ->where('user_id', $student->id)
            ->where('class_monitor_id', $classMonitor->id)
            ->where('month', $month)
            ->exists();

        if ($hasReceipt) {
            throw ValidationException::withMessages([
                'rating' => 'Você já avaliou esta monitoria este mês',
            ]);
        }

        DB::table('monitor_review_receipts')->insert([
            'user_id'          => $student->id,
            'class_monitor_id' => $classMonitor->id,
            'month'            => $month,
        ]);

        return MonitorReview::query()->create([
            'class_monitor_id' => $classMonitor->id,
            'month'            => $month,
            'rating'           => $rating,
            'comment'          => $comment,
        ]);
    }
}
