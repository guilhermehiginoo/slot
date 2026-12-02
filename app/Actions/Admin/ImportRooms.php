<?php

namespace App\Actions\Admin;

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
            $summary = ['created' => 0, 'updated' => 0, 'ignored' => 0];

            foreach ($rows as $row) {
                $existing = null;

                foreach (Room::query()->get(['id', 'building', 'name', 'floor', 'type', 'capacity', 'is_active']) as $room) {
                    if (RoomCsvParser::comparisonKey($room->building, $room->name) === RoomCsvParser::comparisonKey((string) $row['building'], (string) $row['name'])) {
                        $existing = $room;

                        break;
                    }
                }

                if (!$existing) {
                    Room::create($row);
                    $summary['created']++;

                    continue;
                }

                $changed = false;

                foreach (['building', 'floor', 'name', 'type', 'capacity'] as $field) {
                    if ($existing->{$field} != $row[$field]) {
                        $changed = true;

                        break;
                    }
                }

                if (!$changed) {
                    $summary['ignored']++;

                    continue;
                }

                $existing->update($row);
                $summary['updated']++;
            }

            return $summary;
        });
    }
}
