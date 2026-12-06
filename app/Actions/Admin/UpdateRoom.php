<?php

namespace App\Actions\Admin;

use App\Models\Room;

class UpdateRoom
{
    /** @param array<string, mixed> $data */
    public function handle(Room $room, array $data): Room
    {
        $room->update($data);

        return $room;
    }
}
