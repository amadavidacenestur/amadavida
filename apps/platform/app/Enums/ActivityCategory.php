<?php

namespace App\Enums;

enum ActivityCategory: string
{
    case EmotionalRegulation = 'regulacion_emocional';

    case CognitiveRestructuring = 'reestructuracion_cognitiva';

    case NeuropsychologicalRehabilitation = 'rehabilitacion_neuropsicologica';

    case SocialSkills = 'habilidades_sociales';

    case DailyLivingAutonomy = 'autonomia_avd';

    case Psychoeducation = 'psicoeducacion';

    case RelapsePrevention = 'prevencion_recaidas';
}
