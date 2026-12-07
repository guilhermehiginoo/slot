<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Models\{Booking, ClassGroup, ClassMonitor, MonitorReview, Room, Slot, User};
use Carbon\CarbonImmutable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MonitorReviewSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $monitor    = User::query()->where('email', 'monitor@slot.test')->firstOrFail();
        $classGroup = ClassGroup::query()
            ->whereRelation('course', 'code', 'IMD0030')
            ->currentSemester()
            ->where('number', 'T02')
            ->firstOrFail();
        $membership = ClassMonitor::query()
            ->where('user_id', $monitor->id)
            ->where('class_group_id', $classGroup->id)
            ->firstOrFail();

        $this->giveTheDemoStudentAFinishedSession($monitor, $classGroup);

        $month = CarbonImmutable::now(Slot::TIMEZONE)->format('Y-m');

        $this->review($membership, $month, 'lucas.almeida@slot.test', 5, 'Explicou ponteiros com calma e com exemplos no quadro.');
        $this->review($membership, $month, 'beatriz.lima@slot.test', 4, 'Me ajudou a entender a lista 3, mas o atendimento atrasou.');
        $this->review($membership, $month, 'pedro.henrique@slot.test', 5, 'Muito paciente, voltaria com certeza.');
    }

    private function giveTheDemoStudentAFinishedSession(User $monitor, ClassGroup $classGroup): void
    {
        $student = User::query()->where('email', 'student@slot.test')->firstOrFail();

        $hasFinishedSession = $student->bookings()
            ->eligibleForMonitorReview()
            ->whereRelation('slot', 'monitor_id', $monitor->id)
            ->exists();

        if ($hasFinishedSession) {
            return;
        }

        $now    = CarbonImmutable::now(Slot::TIMEZONE);
        $endsAt = $now->subHour()->startOfHour()->max($now->startOfMonth());
        $room   = Room::query()->where(['building' => 'CIVT', 'name' => 'A204'])->firstOrFail();
        $slot   = Slot::query()->create([
            'class_group_id' => $classGroup->id,
            'monitor_id'     => $monitor->id,
            'starts_at'      => $endsAt->subHours(2)->utc(),
            'ends_at'        => $endsAt->utc(),
            'room_id'        => $room->id,
            'location'       => 'CIVT A204',
            'capacity'       => 4,
        ]);

        Booking::query()->create([
            'slot_id' => $slot->id,
            'user_id' => $student->id,
            'subject' => 'Revisão de ponteiros antes da prova.',
            'status'  => BookingStatus::Confirmed,
        ]);
    }

    private function review(ClassMonitor $membership, string $month, string $studentEmail, int $rating, string $comment): void
    {
        $receipt = [
            'user_id'          => User::query()->where('email', $studentEmail)->value('id'),
            'class_monitor_id' => $membership->id,
            'month'            => $month,
        ];

        if (DB::table('monitor_review_receipts')->where($receipt)->exists()) {
            return;
        }

        DB::transaction(function () use ($receipt, $membership, $month, $rating, $comment): void {
            DB::table('monitor_review_receipts')->insert($receipt);

            MonitorReview::query()->create([
                'class_monitor_id' => $membership->id,
                'month'            => $month,
                'rating'           => $rating,
                'comment'          => $comment,
            ]);
        });
    }
}
