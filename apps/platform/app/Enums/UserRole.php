<?php

namespace App\Enums;

enum UserRole: string
{
    case Applicant = 'applicant';
    case Professional = 'professional';
    case Assistant = 'assistant';
    case Administrator = 'administrator';
}
