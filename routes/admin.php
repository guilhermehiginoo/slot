<?php

use App\Http\Controllers\Admin\{ClassGroupController, CourseArchiveController, CourseController, RoomActivationController, RoomController, RoomImportController, UserController};
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'can:viewAny,' . User::class])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::resource('usuarios', UserController::class)
            ->only(['index', 'update'])
            ->names('users')
            ->parameters(['usuarios' => 'user']);
        Route::resource('disciplinas', CourseController::class)
            ->only(['index', 'store', 'update'])
            ->names('courses')
            ->parameters(['disciplinas' => 'course']);
        Route::resource('disciplinas.arquivamento', CourseArchiveController::class)
            ->only('store')
            ->names('courses.archive')
            ->parameters(['disciplinas' => 'course']);
        Route::resource('turmas', ClassGroupController::class)
            ->only(['index', 'store', 'update'])
            ->names('class-groups')
            ->parameters(['turmas' => 'classGroup']);
        Route::resource('salas', RoomController::class)
            ->only(['index', 'store', 'update'])
            ->names('rooms')
            ->parameters(['salas' => 'room']);
        Route::post('salas/{room}/ativacao', [RoomActivationController::class, 'store'])
            ->name('rooms.activation.store');
        Route::delete('salas/{room}/ativacao', [RoomActivationController::class, 'destroy'])
            ->name('rooms.activation.destroy');
        Route::post('salas/importacao', [RoomImportController::class, 'preview'])
            ->name('rooms.import-preview');
        Route::post('salas/importacao/confirmar', [RoomImportController::class, 'confirm'])
            ->name('rooms.import-confirm');
    });
