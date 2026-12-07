<?php

namespace Tests\Feature\Database;

use App\Enums\{BookingStatus, MonitorApplicationStatus, Role};
use App\Models\{Booking, ClassGroup, ClassMonitor, Conversation, Course, Message, MonitorApplication, MonitorInvitation, MonitorReview, Room, RoomReservation, Slot, User};
use Database\Seeders\{BookingSeeder, ClassGroupSeeder, ConversationSeeder, CourseSeeder, MonitorReviewSeeder, MonitorSeeder, RoomSeeder, SlotSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('Cenário: Dados de presença são idempotentes e preservam correções')]
    public function test_attendance_examples_preserve_user_corrections_when_reseeded(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 6)->setTime(12, 0));
        $this->seed();

        foreach (['monitor@slot.test', 'joao.silva@slot.test'] as $email) {
            $monitor = User::firstWhere('email', $email);

            foreach ([BookingStatus::Attended, BookingStatus::NoShow] as $status) {
                $this->assertTrue(Booking::query()->where('status', $status)
                    ->whereRelation('slot', 'monitor_id', $monitor->id)->exists());
            }
        }

        $marked = Booking::query()->where('status', BookingStatus::Attended)->firstOrFail();
        $marked->update(['status' => BookingStatus::NoShow]);
        $slotCount    = Slot::query()->count();
        $bookingCount = Booking::query()->count();
        $this->seed();

        $this->assertSame($slotCount, Slot::query()->count());
        $this->assertSame($bookingCount, Booking::query()->count());
        $this->assertSame(BookingStatus::NoShow, $marked->refresh()->status);
    }

    #[TestDox('Cenário: Seeder cria salas realistas')]
    public function test_room_seeder_creates_realistic_rooms()
    {
        $this->seed(RoomSeeder::class);

        $this->assertDatabaseHas('rooms', ['building' => 'CIVT', 'name' => 'A204', 'capacity' => 40]);
        $this->assertDatabaseHas('rooms', ['building' => 'nPITI', 'name' => 'Sala 101', 'capacity' => 20]);
        $this->assertSame(4, Room::count());
    }

    #[TestDox('Cenário: Seeder de salas é idempotente')]
    public function test_running_room_seeder_twice_does_not_duplicate_rooms()
    {
        $this->seed(RoomSeeder::class);
        $this->seed(RoomSeeder::class);

        $this->assertSame(4, Room::count());
    }

    public function test_seeder_creates_the_users_of_each_role()
    {
        $this->seed();

        $this->assertSame(
            [
                'admin@slot.test'            => Role::Admin,
                'ana.costa@slot.test'        => Role::Professor,
                'beatriz.lima@slot.test'     => Role::Student,
                'camila.rodrigues@slot.test' => Role::Student,
                'carlos.alves@slot.test'     => Role::Professor,
                'fernanda.rocha@slot.test'   => Role::Professor,
                'gabriel.nunes@slot.test'    => Role::Student,
                'joao.silva@slot.test'       => Role::Student,
                'juliana.freitas@slot.test'  => Role::Professor,
                'larissa.melo@slot.test'     => Role::Student,
                'lucas.almeida@slot.test'    => Role::Student,
                'marina.santos@slot.test'    => Role::Student,
                'monitor@slot.test'          => Role::Student,
                'paulo.teixeira@slot.test'   => Role::Professor,
                'pedro.henrique@slot.test'   => Role::Student,
                'professor@slot.test'        => Role::Professor,
                'rafael.souza@slot.test'     => Role::Student,
                'ricardo.menezes@slot.test'  => Role::Professor,
                'student@slot.test'          => Role::Student,
            ],
            User::orderBy('email')->pluck('role', 'email')->all(),
        );
    }

    public function test_seeder_imports_the_imd_courses_from_sigaa()
    {
        $this->seed();

        $data = json_decode((string) file_get_contents(database_path('seeders/data/courses.json')), true);

        $this->assertGreaterThan(500, count($data));
        $this->assertSame(count($data), Course::count());
        $this->assertSame(
            [
                'IMD0012' => 'Introdução às Técnicas de Programação',
                'IMD0029' => 'Estrutura de Dados Básicas I',
                'IMD0030' => 'Linguagem de Programação I',
                'IMD0040' => 'Linguagem de Programação II',
            ],
            Course::whereIn('code', ['IMD0012', 'IMD0029', 'IMD0030', 'IMD0040'])->orderBy('code')->pluck('name', 'code')->all(),
        );

        $course = Course::firstWhere('code', 'IMD0030');
        $this->assertSame(60, $course->workload_hours);
        $this->assertNull($course->description);
        $this->assertSame('linguagem de programacao i', $course->search_name);
    }

    #[TestDox('Cenário: Códigos das disciplinas do seed seguem o formato do cadastro')]
    public function test_seeded_course_codes_follow_the_course_code_format(): void
    {
        $this->seed(CourseSeeder::class);

        $this->assertSame([], Course::query()->pluck('code')->reject(fn (string $code) => preg_match('/^[A-Z]{3}\d{4}$/', $code) === 1)->values()->all());
    }

    public function test_running_the_seeder_twice_does_not_duplicate_courses()
    {
        $this->seed(CourseSeeder::class);
        $count = Course::count();

        $this->seed(CourseSeeder::class);

        $this->assertSame($count, Course::count());
    }

    public function test_seeder_creates_the_class_groups_of_the_current_semester()
    {
        $this->seed();

        $this->assertSame(
            [
                'IMD0012 T01' => ['Ana Costa'],
                'IMD0024 T01' => ['Juliana Freitas'],
                'IMD0028 T01' => ['Fernanda Rocha'],
                'IMD0029 T01' => ['Carlos Alves'],
                'IMD0029 T02' => ['Fernanda Rocha'],
                'IMD0030 T01' => ['Ana Costa', 'Carlos Alves', 'Professor'],
                'IMD0030 T02' => ['Carlos Alves'],
                'IMD0033 T01' => ['Paulo Teixeira'],
                'IMD0041 T01' => ['Professor', 'Ricardo Menezes'],
            ],
            $this->seededClassGroups('2026.2'),
        );
    }

    public function test_seeder_creates_class_groups_of_previous_semesters()
    {
        $this->seed();

        $this->assertSame(['2025.1', '2025.2', '2026.1'], ClassGroup::where('semester', '<', '2026.2')->distinct()->orderBy('semester')->pluck('semester')->all());
        $this->assertSame(
            ['Ana Costa', 'Paulo Teixeira', 'Ricardo Menezes'],
            User::whereIn('id', DB::table('class_group_user')->whereIn(
                'class_group_id',
                ClassGroup::whereRelation('course', 'code', 'IMD0030')->where('semester', '<', '2026.2')->select('id'),
            )->select('user_id'))->orderBy('name')->pluck('name')->all(),
        );
    }

    public function test_running_the_class_group_seeder_twice_does_not_duplicate_anything()
    {
        $this->seed(CourseSeeder::class);
        $this->seed(ClassGroupSeeder::class);
        $this->seed(ClassGroupSeeder::class);

        $this->assertSame(7, User::count());
        $this->assertSame(16, ClassGroup::count());
        $this->assertSame(20, DB::table('class_group_user')->count());
    }

    public function test_seeder_creates_monitors_an_invitation_and_an_application_in_imd0030_t01()
    {
        $this->seed();

        $t01 = $this->imd0030T01();

        $this->assertSame(
            ['João Silva', 'Marina Santos'],
            $t01->monitors()->orderBy('name')->pluck('name')->all(),
        );
        $this->assertSame(
            ['Lucas Almeida'],
            User::whereIn('id', $t01->monitorInvitations()->pending()->select('user_id'))->pluck('name')->all(),
        );
        $this->assertSame(
            ['Aluno', 'Beatriz Lima', 'Gabriel Nunes'],
            User::orderBy('name')->whereIn('id', $t01->monitorApplications()->pending()->select('user_id'))->pluck('name')->all(),
        );
    }

    public function test_seeder_gives_the_demo_student_a_pending_and_a_rejected_application()
    {
        $this->seed();

        $applications = MonitorApplication::query()
            ->whereRelation('student', 'email', 'student@slot.test')
            ->with('classGroup:id,course_id,number', 'classGroup.course:id,code')
            ->get()
            ->mapWithKeys(fn (MonitorApplication $application) => [
                "{$application->classGroup->course->code} {$application->classGroup->number}" => [$application->status, $application->rejection_reason],
            ])
            ->sortKeys()
            ->all();

        $this->assertSame([
            'IMD0030 T01' => [MonitorApplicationStatus::Pending, null],
            'IMD0030 T02' => [MonitorApplicationStatus::Rejected, 'As vagas de monitoria desta turma já foram preenchidas.'],
        ], $applications);
    }

    public function test_seeder_gives_the_demo_monitor_and_student_something_to_see()
    {
        $this->seed();

        $this->assertSame(
            ['IMD0030 T02', 'IMD0041 T01'],
            User::firstWhere('email', 'monitor@slot.test')->monitoredClassGroups()->with('course:id,code')->get()->map(fn (ClassGroup $classGroup) => "{$classGroup->course->code} {$classGroup->number}")->sort()->values()->all(),
        );
        $this->assertSame(1, User::firstWhere('email', 'student@slot.test')->monitorInvitations()->pending()->count());
    }

    public function test_running_the_monitor_seeder_twice_does_not_duplicate_anything()
    {
        $this->seed(CourseSeeder::class);
        $this->seed(ClassGroupSeeder::class);
        $this->seed(MonitorSeeder::class);
        $this->seed(MonitorSeeder::class);

        $this->assertSame(18, User::count());
        $this->assertSame(7, DB::table('class_monitor')->count());
        $this->assertSame(6, MonitorInvitation::count());
        $this->assertSame(6, MonitorApplication::count());
    }

    public function test_seeder_publishes_upcoming_slots_for_the_monitors()
    {
        $this->seed();

        $monitor = User::firstWhere('email', 'monitor@slot.test');

        $this->assertSame(5, Slot::where('monitor_id', $monitor->id)->active()->where('starts_at', '>', now())->count());
        $this->assertSame(1, Slot::where('monitor_id', $monitor->id)->whereNotNull('cancelled_at')->count());
    }

    public function test_running_the_slot_seeder_twice_does_not_duplicate_slots()
    {
        $this->seed();
        $count = Slot::count();

        $this->seed(SlotSeeder::class);

        $this->assertSame($count, Slot::count());
    }

    public function test_seeder_books_seats_and_fills_one_slot_of_imd0030()
    {
        $this->seed();

        $fullSlots = Slot::query()
            ->with('classGroup.course:id,code')
            ->withCount('activeBookings')
            ->get()
            ->filter(fn (Slot $slot) => $slot->active_bookings_count >= $slot->capacity);

        $this->assertCount(1, $fullSlots);
        $this->assertSame('IMD0030', $fullSlots->first()->classGroup->course->code);
        $this->assertSame(13, Booking::count());
        $this->assertSame(2, Booking::where('status', BookingStatus::Cancelled)->count());
        $this->assertSame(1, User::firstWhere('email', 'student@slot.test')->bookings()->where('status', BookingStatus::Cancelled)->count());
    }

    public function test_running_the_booking_seeder_twice_does_not_duplicate_bookings()
    {
        $this->seed();
        $this->seed(BookingSeeder::class);

        $this->assertSame(13, Booking::count());
    }

    public function test_seeder_lets_the_demo_student_review_and_gives_the_demo_monitor_reviews()
    {
        $this->seed();

        $student = User::firstWhere('email', 'student@slot.test');
        $this->assertTrue($student->bookings()->eligibleForMonitorReview()->exists());
        $this->assertSame(0, DB::table('monitor_review_receipts')->where('user_id', $student->id)->count());

        $membership = ClassMonitor::query()
            ->where('user_id', User::where('email', 'monitor@slot.test')->value('id'))
            ->whereHas('classGroup', fn ($query) => $query->currentSemester()->where('number', 'T02')->whereRelation('course', 'code', 'IMD0030'))
            ->firstOrFail();
        $month = now(Slot::TIMEZONE)->format('Y-m');

        $this->assertSame(3, MonitorReview::where('class_monitor_id', $membership->id)->where('month', $month)->whereNotNull('comment')->count());
        $this->assertSame(3, DB::table('monitor_review_receipts')->where('class_monitor_id', $membership->id)->where('month', $month)->count());
    }

    public function test_running_the_monitor_review_seeder_twice_does_not_duplicate_anything()
    {
        $this->seed();
        $counts = [Slot::count(), Booking::count(), MonitorReview::count(), DB::table('monitor_review_receipts')->count()];

        $this->seed(MonitorReviewSeeder::class);

        $this->assertSame($counts, [Slot::count(), Booking::count(), MonitorReview::count(), DB::table('monitor_review_receipts')->count()]);
    }

    #[TestDox('Cenário: Rodar o seed de novo')]
    public function test_running_the_whole_seeder_twice_does_not_fail_or_duplicate_anything()
    {
        $tables = ['users', 'rooms', 'courses', 'class_groups', 'class_monitor', 'monitor_invitations', 'monitor_applications', 'slots', 'bookings', 'monitor_reviews', 'monitor_review_receipts', 'conversations', 'messages'];

        $this->seed();
        $counts = array_map(fn (string $table) => DB::table($table)->count(), $tables);

        $this->seed();

        $this->assertSame($counts, array_map(fn (string $table) => DB::table($table)->count(), $tables));
    }

    private function imd0030T01(): ClassGroup
    {
        return ClassGroup::query()
            ->whereRelation('course', 'code', 'IMD0030')
            ->where('semester', '2026.2')
            ->where('number', 'T01')
            ->firstOrFail();
    }

    /**
     * @return array<string, list<string>>
     */
    private function seededClassGroups(string $semester): array
    {
        return ClassGroup::query()
            ->where('semester', $semester)
            ->with(['course:id,code', 'professors:id,name'])
            ->get()
            ->mapWithKeys(fn (ClassGroup $classGroup) => [
                "{$classGroup->course->code} {$classGroup->number}" => $classGroup->professors->pluck('name')->sort()->values()->all(),
            ])
            ->sortKeys()
            ->all();
    }

    public function test_seeder_creates_demo_conversations()
    {
        $this->seed();

        $student = User::firstWhere('email', 'student@slot.test');

        foreach (['monitor@slot.test', 'ana.costa@slot.test'] as $email) {
            $conversation = Conversation::query()->between($student, User::firstWhere('email', $email))->first();

            $this->assertNotNull($conversation);
            $this->assertLessThan($conversation->user_two_id, $conversation->user_one_id);
            $this->assertGreaterThan(1, $conversation->messages()->count());
        }
    }

    public function test_running_the_conversation_seeder_twice_does_not_duplicate_anything()
    {
        $this->seed();
        $conversations = Conversation::count();
        $messages      = Message::count();

        $this->seed(ConversationSeeder::class);

        $this->assertSame($conversations, Conversation::count());
        $this->assertSame($messages, Message::count());
    }

    #[TestDox('Cenário: Horários presenciais usam as salas cadastradas')]
    public function test_in_person_slots_use_the_registered_rooms(): void
    {
        $this->seed();

        $a204       = Room::firstWhere(['building' => 'CIVT', 'name' => 'A204']);
        $monitorT02 = Slot::query()
            ->whereRelation('monitor', 'email', 'monitor@slot.test')
            ->whereHas('classGroup', fn ($query) => $query->where('number', 'T02')->whereRelation('course', 'code', 'IMD0030'))
            ->get();
        $online = Slot::query()->whereRelation('monitor', 'email', 'marina.santos@slot.test')->get();

        $this->assertNotEmpty($monitorT02);
        $this->assertSame([$a204->id], $monitorT02->pluck('room_id')->unique()->values()->all());
        $this->assertSame(['CIVT A204'], $monitorT02->pluck('location')->unique()->values()->all());
        $this->assertNotEmpty($online);
        $this->assertSame([null], $online->pluck('room_id')->unique()->values()->all());
        $this->assertSame(['Google Meet'], $online->pluck('location')->unique()->values()->all());
    }

    #[TestDox('Cenário: Reservas de sala de demonstração')]
    public function test_seeder_creates_two_upcoming_room_reservations_once(): void
    {
        $this->seed();
        $this->seed();

        $reservations = RoomReservation::query()->whereNull('cancelled_at')->where('starts_at', '>', now())->get();

        $this->assertCount(2, $reservations);
        $this->assertCount(2, $reservations->pluck('room_id')->unique());
        $this->assertSame(
            ['joao.silva@slot.test', 'monitor@slot.test'],
            User::whereIn('id', $reservations->pluck('user_id'))->orderBy('email')->pluck('email')->all(),
        );
    }

    #[TestDox('Cenário: Conversas mostram avaliação e mensagens não lidas')]
    public function test_conversations_offer_a_chat_review_and_an_unread_message(): void
    {
        $this->seed();

        $lucas        = User::firstWhere('email', 'lucas.almeida@slot.test');
        $monitor      = User::firstWhere('email', 'monitor@slot.test');
        $conversation = Conversation::query()->between($lucas, User::firstWhere('email', 'joao.silva@slot.test'))->firstOrFail();

        $this->assertTrue($lucas->can('createFromConversation', [MonitorReview::class, $conversation]));
        $this->assertTrue(Message::query()->unreadFor($monitor)
            ->whereIn('conversation_id', Conversation::query()->where('user_one_id', $monitor->id)->orWhere('user_two_id', $monitor->id)->select('id'))
            ->exists());
    }
}
