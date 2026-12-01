<?php

namespace App\Actions\Monitoring;

use App\Enums\MonitorApplicationStatus;
use App\Models\{ClassMonitor, MonitorApplication, User};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewMonitorApplication
{
    /**
     * @throws ValidationException
     */
    public function handle(User $professor, MonitorApplication $application, MonitorApplicationStatus $status, ?string $rejectionReason): void
    {
        DB::transaction(function () use ($professor, $application, $status, $rejectionReason): void {
            $pending = MonitorApplication::whereKey($application->id)->pending()->lockForUpdate()->first();

            if ($pending === null) {
                throw ValidationException::withMessages(['application' => 'Esta solicitação não está mais pendente.']);
            }

            $pending->update([
                'status'           => $status,
                'rejection_reason' => $status === MonitorApplicationStatus::Rejected ? $rejectionReason : null,
            ]);

            if ($status === MonitorApplicationStatus::Approved) {
                User::query()->lockForUpdate()->findOrFail($pending->user_id);
                ClassMonitor::query()->upsert([[
                    'class_group_id' => $pending->class_group_id,
                    'user_id'        => $pending->user_id,
                    'appointed_by'   => $professor->id,
                    'appointed_at'   => now(),
                    'removed_at'     => null,
                ]], ['class_group_id', 'user_id'], ['appointed_by', 'appointed_at', 'removed_at']);
            }
        }, attempts: 3);
    }
}
