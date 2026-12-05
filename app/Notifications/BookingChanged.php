<?php

namespace App\Notifications;

use App\Models\{Slot, User};
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private Slot $slot, private string $title)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $this->slot->loadMissing('classGroup.course');
        $group  = $this->slot->classGroup;
        $course = $group->course;
        $time   = $this->slot->starts_at->setTimezone(Slot::TIMEZONE)->format('d/m/Y H:i');

        return (new MailMessage())
            ->subject($this->title)
            ->greeting("Olá, {$notifiable->name}!")
            ->line($this->title . '.')
            ->line("Disciplina: {$course->code} — {$course->name} · Turma {$group->number}")
            ->line("Horário da monitoria: {$time} (horário de Natal).");
    }
}
