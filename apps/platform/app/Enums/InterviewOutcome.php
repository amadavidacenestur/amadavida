<?php

namespace App\Enums;

enum InterviewOutcome: string
{
    case ContinueCare = 'continue';
    case Refer = 'refer';
    case Close = 'close';
    case NoShow = 'no_show';
}
