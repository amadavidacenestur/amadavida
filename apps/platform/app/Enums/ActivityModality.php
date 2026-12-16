<?php

namespace App\Enums;

enum ActivityModality: string
{
    case Individual = 'individual';

    case Group = 'grupal';

    case Family = 'familiar';

    case Homework = 'tarea_casa';
}
