<?php

namespace Tests\Feature\Monitoring;

use App\Enums\{BookingStatus, Role};
use App\Models\{Booking, ClassGroup, Course, Slot, User};
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class UpcomingAppointmentsTest extends TestCase
{
    use RefreshDatabase;

    private User $monitor;

    private ClassGroup $group;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-01 12:00:00', 'UTC'));
        $this->monitor = User::factory()->create();
        $this->group   = ClassGroup::factory()->for(Course::factory()->create([
            'code' => 'IMD0030',
            'name' => 'Linguagem de Programação I',
        ]))->create(['number' => 'T01']);
        $this->group->monitors()->attach($this->monitor->id, [
            'appointed_by' => $this->monitor->id,
            'appointed_at' => now(),
        ]);
    }

    #[TestDox('Cenário: Monitor consulta seus próximos atendimentos')]
    public function test_monitor_sees_own_upcoming_appointments_ordered(): void
    {
        $later      = $this->book($this->slot('2026-12-04 17:00:00'), 'Marina', 'Recursão');
        $soonerSlot = $this->slot('2026-12-02 01:00:00');
        $bea        = $this->book($soonerSlot, 'Beatriz', 'Listas');
        $ana        = $this->book($soonerSlot, 'Ana', 'Ponteiros');

        $this->actingAs($this->monitor)->get('/monitorias/atendimentos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('monitoring/appointments/index')
                ->has('appointments.data', 3)
                ->where('appointments.data.0.id', $ana->id)
                ->where('appointments.data.0.student.name', 'Ana')
                ->where('appointments.data.0.subject', 'Ponteiros')
                ->where('appointments.data.0.slot.starts_at', '2026-12-01T22:00:00-03:00')
                ->where('appointments.data.0.slot.ends_at', '2026-12-01T23:00:00-03:00')
                ->where('appointments.data.0.slot.course.code', 'IMD0030')
                ->where('appointments.data.0.slot.class_group', 'T01')
                ->where('appointments.data.0.slot.location', 'CIVT A204')
                ->where('appointments.data.1.id', $bea->id)
                ->where('appointments.data.2.id', $later->id));
    }

    #[TestDox('Cenário: Dados de outros monitores e atendimentos inválidos ficam ocultos')]
    public function test_invalid_and_other_monitors_appointments_are_excluded(): void
    {
        $visible = $this->book($this->slot('2026-12-02 17:00:00'), 'Aluno visível');
        $this->book($this->slot('2026-11-30 17:00:00'), 'Passado');
        $this->book($this->slot('2026-12-01 12:00:00'), 'Iniciado');
        $this->book($this->slot('2026-12-03 17:00:00', ['cancelled_at' => now()]), 'Horário cancelado');
        $this->book($this->slot('2026-12-04 17:00:00'), 'Agendamento cancelado')
            ->update(['status' => BookingStatus::Cancelled]);
        $this->book($this->slot('2026-12-05 17:00:00', ['monitor_id' => User::factory()->create()->id]), 'Outro monitor');

        $otherGroup = ClassGroup::factory()->create();
        $otherGroup->monitors()->attach($this->monitor->id, [
            'appointed_by' => $this->monitor->id,
            'appointed_at' => now()->subDays(2),
            'removed_at'   => now()->subDay(),
        ]);
        $this->book($this->slot('2026-12-06 17:00:00', ['class_group_id' => $otherGroup->id]), 'Vínculo removido');

        $this->actingAs($this->monitor)->get('/monitorias/atendimentos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('appointments.data', 1)
                ->where('appointments.data.0.id', $visible->id));
    }

    #[TestDox('Cenário: Perfil do aluno respeita a privacidade')]
    public function test_student_profiles_never_expose_private_fields(): void
    {
        $this->book($this->slot('2026-12-02 17:00:00'), 'Aluno');

        $response = $this->actingAs($this->monitor)->get('/monitorias/atendimentos')->assertOk();

        $response->assertInertia(fn (Assert $page) => $page
            ->has('appointments.data.0.student', fn (Assert $student) => $student
                ->has('id')
                ->where('name', 'Aluno')
                ->where('role', Role::Student->value)
                ->missing('email')
                ->missing('password')
                ->missing('remember_token')));
    }

    #[TestDox('Cenário: Quem não é monitor não acessa a lista')]
    public function test_only_verified_active_student_monitors_can_access(): void
    {
        $this->get('/monitorias/atendimentos')->assertRedirect(route('login'));

        foreach ([Role::Student, Role::Professor, Role::Admin] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)->get('/monitorias/atendimentos')->assertForbidden();
        }

        $this->monitor->forceFill(['email_verified_at' => null])->save();
        $this->actingAs($this->monitor)->get('/monitorias/atendimentos')
            ->assertRedirect(route('verification.notice'));

        $this->monitor->forceFill(['email_verified_at' => now()])->save();
        $this->group->monitors()->updateExistingPivot($this->monitor->id, ['removed_at' => now()]);
        $this->actingAs($this->monitor)->get('/monitorias/atendimentos')->assertForbidden();
    }

    #[TestDox('Cenário: Lista vazia e assunto ausente')]
    public function test_empty_list_and_missing_subject_are_supported(): void
    {
        $this->actingAs($this->monitor)->get('/monitorias/atendimentos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('appointments.data', 0)
                ->where('appointments.total', 0));

        $this->book($this->slot('2026-12-02 17:00:00'), 'Aluno', null);

        $this->get('/monitorias/atendimentos')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('appointments.data', 1)
                ->where('appointments.data.0.subject', null));
    }

    #[TestDox('Cenário: Muitos agendamentos são paginados sem perder a ordenação')]
    public function test_appointments_are_paginated_and_stably_ordered(): void
    {
        $slot = $this->slot('2026-12-02 17:00:00', ['capacity' => 20]);
        $ids  = [];

        foreach (range(1, 16) as $number) {
            $ids[] = $this->book($slot, sprintf('Aluno %02d', $number))->id;
        }

        $this->actingAs($this->monitor)->get('/monitorias/atendimentos')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('appointments.data', 15)
                ->where('appointments.total', 16)
                ->where('appointments.data.0.id', $ids[0])
                ->where('appointments.data.14.id', $ids[14]));

        $this->get('/monitorias/atendimentos?page=2')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('appointments.data', 1)
                ->where('appointments.data.0.id', $ids[15]));
    }

    /** @param array<string, mixed> $attributes */
    private function slot(string $startsAt, array $attributes = []): Slot
    {
        return Slot::factory()->for($this->group)->for($this->monitor, 'monitor')->create([
            'starts_at' => $startsAt,
            'ends_at'   => CarbonImmutable::parse($startsAt, 'UTC')->addHour(),
            'location'  => 'CIVT A204',
            ...$attributes,
        ]);
    }

    private function book(Slot $slot, string $name, ?string $subject = 'Dúvidas da disciplina'): Booking
    {
        return Booking::factory()->for($slot)->for(User::factory()->create(['name' => $name]), 'student')->create([
            'subject' => $subject,
        ]);
    }
}
