<?php

namespace App\Actions\Admin;

use App\Models\Room;

class SetRoomActive
{
    public function handle(Room $room, bool $isActive): Room
    {
        $room->update(['is_active' => $isActive]);

        return $room;
    }
}
