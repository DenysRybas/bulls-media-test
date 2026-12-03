<?php

namespace App\Enums;

/**
 * Lifecycle of an import run. Skipped rows do not fail a run; they are counted and logged.
 */
enum ImportStatus: string
{
    case Pending = 'pending';
    case Running = 'running';
    case Succeeded = 'succeeded';
    case Failed = 'failed';

    /**
     * Whether the run has ended.
     */
    public function isFinished(): bool
    {
        return $this === self::Succeeded || $this === self::Failed;
    }
}
