<?php

namespace App\Services\Import;

/**
 * Counters and messages collected while importing one spreadsheet; stored on its import run.
 */
final class ImportLog
{
    public int $rowsRead = 0;

    public int $rowsWritten = 0;

    public int $rowsSkipped = 0;

    /** @var list<array{level: string, message: string, tab?: string, table?: string, row?: int}> */
    private array $messages = [];

    /**
     * Something was skipped (a row or a column) but the rest went on.
     *
     * @param  array{tab?: string, table?: string, row?: int}  $context
     */
    public function warning(string $message, array $context = []): void
    {
        $this->messages[] = ['level' => 'warning', 'message' => $message, ...$context];
    }

    /**
     * A tab, a table mapping or the whole spreadsheet could not be imported. Marks the run as failed.
     *
     * @param  array{tab?: string, table?: string, row?: int}  $context
     */
    public function error(string $message, array $context = []): void
    {
        $this->messages[] = ['level' => 'error', 'message' => $message, ...$context];
    }

    public function hasErrors(): bool
    {
        return in_array('error', array_column($this->messages, 'level'), true);
    }

    /**
     * @return list<array{level: string, message: string, tab?: string, table?: string, row?: int}>
     */
    public function messages(): array
    {
        return $this->messages;
    }
}
