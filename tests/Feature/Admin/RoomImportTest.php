<?php

namespace Tests\Feature\Admin;

use App\Enums\RoomType;
use App\Models\{Room, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class RoomImportTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('Cenário: Admin importa o levantamento')]
    public function test_import_creates_rooms_and_reports_summary()
    {
        $admin = User::factory()->admin()->create();
        $csv   = UploadedFile::fake()->createWithContent(
            'rooms.csv',
            "building;floor;name;type;capacity\nCIVT;2;A204;classroom;40\nnPITI;1;101;lab;30\n",
        );

        $this->actingAs($admin)
            ->post(route('admin.rooms.import-confirm'), ['csv' => $csv, 'confirm' => 1])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('roomImport.created', 2)
            ->assertInertiaFlash('roomImport.updated', 0)
            ->assertInertiaFlash('roomImport.ignored', 0)
            ->assertInertiaFlash('roomImport.invalid', 0)
            ->assertRedirect(route('admin.rooms.index'));

        $this->assertDatabaseCount('rooms', 2);
        $this->assertDatabaseHas('rooms', ['building' => 'CIVT', 'name' => 'A204', 'capacity' => 40]);
    }

    #[TestDox('Cenário: Reimportar atualiza sem duplicar')]
    public function test_reimport_updates_capacity_without_duplicate()
    {
        $admin = User::factory()->admin()->create();
        Room::factory()->create(['building' => 'CIVT', 'name' => 'A204', 'capacity' => 30]);
        $csv = UploadedFile::fake()->createWithContent(
            'rooms.csv',
            "building;floor;name;type;capacity\nCIVT;2;A204;classroom;40\n",
        );

        $this->actingAs($admin)
            ->post(route('admin.rooms.import-confirm'), ['csv' => $csv, 'confirm' => 1])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('roomImport.created', 0)
            ->assertInertiaFlash('roomImport.updated', 1)
            ->assertInertiaFlash('roomImport.ignored', 0);

        $this->assertDatabaseCount('rooms', 1);
        $this->assertDatabaseHas('rooms', ['building' => 'CIVT', 'name' => 'A204', 'capacity' => 40]);
    }

    #[TestDox('Cenário: Reimportação idêntica ignora linha sem alteração')]
    public function test_identical_reimport_reports_ignored_without_updating()
    {
        $admin = User::factory()->admin()->create();
        Room::factory()->create([
            'building' => 'CIVT',
            'floor'    => 2,
            'name'     => 'A204',
            'type'     => RoomType::Classroom,
            'capacity' => 40,
        ]);
        $csv = UploadedFile::fake()->createWithContent(
            'rooms.csv',
            "building;floor;name;type;capacity\nCIVT;2;A204;classroom;40\n",
        );

        $this->actingAs($admin)
            ->post(route('admin.rooms.import-confirm'), ['csv' => $csv, 'confirm' => 1])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('roomImport.created', 0)
            ->assertInertiaFlash('roomImport.updated', 0)
            ->assertInertiaFlash('roomImport.ignored', 1)
            ->assertInertiaFlash('roomImport.invalid', 0);

        $this->assertDatabaseCount('rooms', 1);
    }

    #[TestDox('Cenário: Importação não grava pela metade')]
    public function test_preview_blocks_partial_import_without_confirmation()
    {
        $admin = User::factory()->admin()->create();
        $csv   = UploadedFile::fake()->createWithContent(
            'rooms.csv',
            "building;floor;name;type;capacity\nCIVT;2;A204;classroom;40\nnPITI;1;101;lab;0\n",
        );

        $this->actingAs($admin)
            ->post(route('admin.rooms.import-preview'), ['csv' => $csv])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('roomImport.valid', 1)
            ->assertInertiaFlash('roomImport.invalid', 1)
            ->assertInertiaFlash('roomImport.errors.0.line', 3)
            ->assertInertiaFlash('roomImport.errors.0.reason', 'capacity deve ser inteiro positivo entre 1 e 1000');

        $this->assertDatabaseCount('rooms', 0);
        $this->assertDatabaseMissing('rooms', ['name' => 'A204']);
    }

    #[TestDox('Cenário: Importação parcial exige confirmação')]
    public function test_partial_import_requires_explicit_confirmation()
    {
        $admin = User::factory()->admin()->create();
        $csv   = UploadedFile::fake()->createWithContent(
            'rooms.csv',
            "building;floor;name;type;capacity\nCIVT;2;A204;classroom;40\nnPITI;1;101;lab;0\n",
        );

        $this->actingAs($admin)
            ->postJson(route('admin.rooms.import-confirm'), ['csv' => $csv])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['confirm']);

        $this->assertDatabaseCount('rooms', 0);

        $confirmedCsv = UploadedFile::fake()->createWithContent(
            'rooms.csv',
            "building;floor;name;type;capacity\nCIVT;2;A204;classroom;40\nnPITI;1;101;lab;0\n",
        );

        $this->actingAs($admin)
            ->post(route('admin.rooms.import-confirm'), ['csv' => $confirmedCsv, 'confirm' => true])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('roomImport.created', 1)
            ->assertInertiaFlash('roomImport.updated', 0)
            ->assertInertiaFlash('roomImport.ignored', 0)
            ->assertInertiaFlash('roomImport.invalid', 1)
            ->assertInertiaFlash('roomImport.errors.0.line', 3)
            ->assertInertiaFlash('roomImport.errors.0.reason', 'capacity deve ser inteiro positivo entre 1 e 1000');

        $this->assertDatabaseCount('rooms', 1);
        $this->assertDatabaseHas('rooms', ['building' => 'CIVT', 'name' => 'A204']);
        $this->assertDatabaseMissing('rooms', ['name' => '101']);
    }

    #[TestDox('Cenário: CSV contém duplicidade normalizada')]
    public function test_normalized_duplicate_is_reported_by_line()
    {
        $admin = User::factory()->admin()->create();
        $csv   = UploadedFile::fake()->createWithContent(
            'rooms.csv',
            "building;floor;name;type;capacity\n CIVT ;2;Á204;classroom;40\nCivt;2;A204;lab;30\n",
        );

        $this->actingAs($admin)
            ->post(route('admin.rooms.import-preview'), ['csv' => $csv])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('roomImport.valid', 1)
            ->assertInertiaFlash('roomImport.invalid', 1)
            ->assertInertiaFlash('roomImport.errors.0.line', 3)
            ->assertInertiaFlash('roomImport.errors.0.reason', 'duplicata de prédio e nome; a primeira ocorrência está na linha 2');

        $this->assertDatabaseCount('rooms', 0);
    }
}
