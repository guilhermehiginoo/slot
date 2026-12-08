<?php

namespace App\Enums;

enum CourseFilter: string
{
    case All          = 'all';
    case WithMonitors = 'with_monitors';
    case WithSlots    = 'with_slots';
}
