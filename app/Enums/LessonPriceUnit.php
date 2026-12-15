<?php

namespace App\Enums;

enum LessonPriceUnit: string
{
    case Day = 'day';
    case Session = 'session';
    case Course = 'course';
}
