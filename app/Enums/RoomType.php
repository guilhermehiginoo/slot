<?php

namespace App\Enums;

enum RoomType: string
{
    case Classroom  = 'classroom';
    case Lab        = 'lab';
    case StudyRoom  = 'study_room';
    case Auditorium = 'auditorium';
}
