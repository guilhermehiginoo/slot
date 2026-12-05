<?php

namespace App\Actions\Admin;

use App\Enums\RoomType;
use App\Models\Room;
use App\Support\RoomCsvParser;
use Illuminate\Support\Facades\DB;

class ImportRooms
{
    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{created: int, updated: int, ignored: int}
     */
    public function handle(array $rows): array
    {
        return DB::transaction(function () use ($rows): array {
            $plan = $this->plan($rows);

            foreach ($plan['create'] as $row) {
                Room::create($row);
            }

            foreach ($plan['update'] as [$room, $row]) {
                $room->update($row);
            }

            return $plan['summary'];
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{created: int, updated: int, ignored: int}
     */
    public function preview(array $rows): array
    {
        return $this->plan($rows)['summary'];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     * @return array{summary: array{created: int, updated: int, ignored: int}, create: array<int, array<string, mixed>>, update: array<int, array{Room, array<string, mixed>}>}
     */
    private function plan(array $rows): array
    {
        $summary = ['created' => 0, 'updated' => 0, 'ignored' => 0];
        $create  = [];
        $update  = [];

        $rooms = Room::query()->get()->keyBy(
            fn (Room $room): string => RoomCsvParser::comparisonKey($room->building, $room->name)
        );

        foreach ($rows as $row) {
            $existing = $rooms->get(RoomCsvParser::comparisonKey((string) $row['building'], (string) $row['name']));

            if (!$existing instanceof Room) {
                $create[] = $row;
                $summary['created']++;

                continue;
            }

            if (!$this->hasChanges($existing, $row)) {
                $summary['ignored']++;

                continue;
            }

            $update[] = [$existing, $row];
            $summary['updated']++;
        }

        return [
            'summary' => $summary,
            'create'  => $create,
            'update'  => $update,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function hasChanges(Room $existing, array $row): bool
    {
        return $existing->building !== (string) $row['building']
            || $existing->floor !== (int) $row['floor']
            || $existing->name !== (string) $row['name']
            || $existing->type !== RoomType::from((string) $row['type'])
            || $existing->capacity !== (int) $row['capacity'];
    }
}
