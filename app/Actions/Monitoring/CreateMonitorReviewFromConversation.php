<?php

namespace App\Actions\Monitoring;

use App\Models\{ClassMonitor, Conversation, MonitorReview, User};
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Validation\ValidationException;

class CreateMonitorReviewFromConversation
{
    public function __construct(private RecordMonitorReview $recordMonitorReview)
    {
    }

    /**
     * @throws ValidationException
     */
    public function handle(User $student, Conversation $conversation, int $classGroupId, int $rating, ?string $comment): MonitorReview
    {
        return DB::transaction(function () use ($student, $conversation, $classGroupId, $rating, $comment): MonitorReview {
            User::query()->lockForUpdate()->findOrFail($student->id);
            Gate::forUser($student)->authorize('createFromConversation', [MonitorReview::class, $conversation]);

            $classMonitor = ClassMonitor::query()
                ->reviewableFor($conversation->otherParticipantId($student))
                ->where('class_group_id', $classGroupId)
                ->firstOrFail();

            return $this->recordMonitorReview->handle($student, $classMonitor, $rating, $comment);
        }, attempts: 3);
    }
}
