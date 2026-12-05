<?php

namespace App\Enums;

/**
 * Lifecycle of an import run. Skipped rows do not fail a run; they are counted and logged.
 */
enum ImportStatusEnum: string
{
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
}
