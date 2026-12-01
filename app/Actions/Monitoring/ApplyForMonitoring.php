<?php

namespace App\Actions\Monitoring;

use App\Models\{ClassGroup, MonitorApplication, User};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApplyForMonitoring
{
    /**
     * @throws ValidationException
     */
    public function handle(User $student, ClassGroup $classGroup, ?string $message): MonitorApplication
    {
        return DB::transaction(function () use ($student, $classGroup, $message): MonitorApplication {
            User::query()->lockForUpdate()->findOrFail($student->id);

            $hasPending = $classGroup->monitorApplications()->pending()->where('user_id', $student->id)->exists();

            if ($hasPending) {
                throw ValidationException::withMessages(['application' => 'Você já tem uma solicitação pendente para esta turma']);
            }

            return $classGroup->monitorApplications()->create([
                'user_id' => $student->id,
                'message' => $message,
            ]);
        }, attempts: 3);
    }
}
