<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Models\{Booking, Slot, User};
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $fullSlot = $this->firstUpcomingSlot('monitor@slot.test', 'IMD0030', 'T02');

        $this->book($fullSlot, 'lucas.almeida@slot.test', 'Ponteiros e alocação dinâmica em C++.');
        $this->book($fullSlot, 'beatriz.lima@slot.test', 'Dúvidas na lista 3 de classes e objetos.');
        $this->book($fullSlot, 'student@slot.test', 'Sobrecarga de operadores.');
        $this->book($fullSlot, 'pedro.henrique@slot.test', null);

        $openSlot = $this->firstUpcomingSlot('joao.silva@slot.test', 'IMD0030', 'T01');

        $this->book($openSlot, 'student@slot.test', 'Revisão para a segunda unidade.');
        $this->book($openSlot, 'gabriel.nunes@slot.test', 'Herança e polimorfismo.');
        $this->book($openSlot, 'rafael.souza@slot.test', 'Templates.', BookingStatus::Cancelled);

        $this->book(
            $this->firstUpcomingSlot('monitor@slot.test', 'IMD0041', 'T01'),
            'student@slot.test',
            'Dúvidas sobre recursão.',
            BookingStatus::Cancelled,
        );
    }

    private function firstUpcomingSlot(string $monitorEmail, string $code, string $number): Slot
    {
        return Slot::query()
            ->active()
            ->upcoming()
            ->whereRelation('monitor', 'email', $monitorEmail)
            ->whereHas('classGroup', fn ($query) => $query
                ->currentSemester()
                ->where('number', $number)
                ->whereRelation('course', 'code', $code))
            ->orderBy('starts_at')
            ->firstOrFail();
    }

    private function book(Slot $slot, string $studentEmail, ?string $subject, BookingStatus $status = BookingStatus::Confirmed): void
    {
        Booking::query()->firstOrCreate(
            ['slot_id' => $slot->id, 'user_id' => User::query()->where('email', $studentEmail)->value('id')],
            ['subject' => $subject, 'status' => $status],
        );
    }
}
