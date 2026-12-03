<?php

namespace App\Enums;

/**
 * What started an import run.
 */
enum ImportTrigger: string
{
    case Schedule = 'schedule';
    case Manual = 'manual';
    case Cli = 'cli';
}
