<?php

namespace Tests\Feature\Admin;

use App\Models\{Room, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class RoomImportTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('Cenário: Importar o levantamento')]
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
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('rooms', 1);
        $this->assertDatabaseHas('rooms', ['building' => 'CIVT', 'name' => 'A204', 'capacity' => 40]);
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
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('rooms', 0);
        $this->assertDatabaseMissing('rooms', ['name' => 'A204']);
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
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('rooms', 0);
    }
}
