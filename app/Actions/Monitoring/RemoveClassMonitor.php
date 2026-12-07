<?php

namespace App\Actions\Monitoring;

use App\Models\{ClassGroup, ClassMonitor, Slot, User};
use Illuminate\Support\Facades\DB;

class RemoveClassMonitor
{
    public function __construct(private CancelSlot $cancelSlot)
    {
    }

    public function handle(ClassGroup $classGroup, User $monitor): void
    {
        DB::transaction(function () use ($classGroup, $monitor): void {
            User::query()->lockForUpdate()->findOrFail($monitor->id);
            $now = now();
            ClassMonitor::query()->active()
                ->where('class_group_id', $classGroup->id)
                ->where('user_id', $monitor->id)
                ->update(['removed_at' => $now]);

            Slot::query()->active()
                ->where('class_group_id', $classGroup->id)
                ->where('monitor_id', $monitor->id)
                ->where('starts_at', '>', $now)
                ->get()
                ->each(fn (Slot $slot) => $this->cancelSlot->handle($slot));
        }, attempts: 3);
    }
}
