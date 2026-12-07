<?php

namespace App\Actions\Admin;

use App\Models\Room;

class CreateRoom
{
    /** @param array<string, mixed> $data */
    public function handle(array $data): Room
    {
        return Room::create($data);
    }
}
