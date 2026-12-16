<?php

namespace App\Enums;

enum ActivityAgeGroup: string
{
    case Children = 'ninos';

    case Adolescents = 'adolescentes';

    case Adults = 'adultos';

    case OlderAdults = 'adulto_mayor';
}
