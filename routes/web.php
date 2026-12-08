<?php

use App\Http\Controllers\{BookingController, ConversationController, CourseController, DashboardController, MessageController, MonitorApplicationController, MonitorInvitationController, PersonController, RoomController, RoomReservationController};
use App\Http\Controllers\Monitoring\{AppointmentController, AttendanceController, ConversationMonitorReviewController, MonitorReviewController, SlotController};
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('visao-geral', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('salas-disponiveis', [RoomReservationController::class, 'index'])->name('room-reservations.index');
    Route::post('reservas-de-salas', [RoomReservationController::class, 'store'])->name('room-reservations.store');
    Route::delete('reservas-de-salas/{roomReservation}', [RoomReservationController::class, 'destroy'])->name('room-reservations.destroy');
    Route::get('salas/{room}', [RoomController::class, 'show'])->name('rooms.show');

    Route::resource('disciplinas', CourseController::class)
        ->only(['index', 'show'])
        ->names('courses')
        ->parameters(['disciplinas' => 'course:code']);

    Route::resource('pessoas', PersonController::class)
        ->only(['index', 'show'])
        ->names('people')
        ->parameters(['pessoas' => 'user']);

    Route::post('pessoas/{user}/conversas', [ConversationController::class, 'store'])->name('people.conversations.store');
    Route::get('mensagens', [ConversationController::class, 'index'])->name('conversations.index');
    Route::get('mensagens/{conversation}', [ConversationController::class, 'show'])->name('conversations.show');
    Route::post('mensagens/{conversation}/mensagens', [MessageController::class, 'store'])->name('conversations.messages.store');
    Route::patch('mensagens/{conversation}/mensagens/{message}', [MessageController::class, 'update'])->scopeBindings()->name('conversations.messages.update');
    Route::delete('mensagens/{conversation}/mensagens/{message}', [MessageController::class, 'destroy'])->scopeBindings()->name('conversations.messages.destroy');
    Route::post('mensagens/{conversation}/avaliacoes', [ConversationMonitorReviewController::class, 'store'])->name('conversations.reviews.store');

    Route::get('monitorias/avaliacoes', [MonitorReviewController::class, 'index'])->name('monitor.reviews.index');
    Route::get('monitorias/atendimentos', [AppointmentController::class, 'index'])->name('monitor.appointments.index');
    Route::get('monitorias/presencas', [AttendanceController::class, 'index'])->name('monitor.attendance.index');
    Route::patch('monitorias/presencas/{booking}', [AttendanceController::class, 'update'])->name('monitor.attendance.update');
    Route::post('meus-agendamentos/{booking}/avaliacoes', [MonitorReviewController::class, 'store'])->name('monitor.reviews.store');

    Route::prefix('monitorias/horarios')->name('monitor.slots.')->group(function () {
        Route::get('/', [SlotController::class, 'index'])->name('index');
        Route::post('turmas/{classGroup}', [SlotController::class, 'store'])->name('store');
        Route::patch('{slot}', [SlotController::class, 'update'])->name('update');
        Route::delete('{slot}', [SlotController::class, 'destroy'])->name('destroy');
    });

    Route::patch('convites/{monitorInvitation}', [MonitorInvitationController::class, 'update'])->name('invitations.update');

    Route::post('turmas/{classGroup}/solicitacoes', [MonitorApplicationController::class, 'store'])->name('class-groups.applications.store');

    Route::get('meus-agendamentos', [BookingController::class, 'index'])->name('bookings.index');
    Route::delete('meus-agendamentos/{booking}', [BookingController::class, 'destroy'])->name('bookings.destroy');
    Route::post('horarios/{slot}/agendamentos', [BookingController::class, 'store'])->name('bookings.store');
});

require __DIR__ . '/settings.php';

require __DIR__ . '/admin.php';

require __DIR__ . '/professor.php';
