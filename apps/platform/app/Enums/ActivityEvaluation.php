<?php

namespace App\Enums;

enum ActivityEvaluation: string
{
    case BooleanStatus = 'boolean_status';

    case LikertFive = 'likert_5';

    case Percentage = 'percentage';
}
