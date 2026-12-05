<?php

namespace App\Enums;

/**
 * What started an import run.
 */
enum ImportTriggerEnum: string
{
    case Schedule = 'schedule';
    case Manual = 'manual';
    case Cli = 'cli';
}
