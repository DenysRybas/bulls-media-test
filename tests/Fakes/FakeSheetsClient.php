<?php

namespace Tests\Fakes;

use App\Services\Sheets\SheetsClient;
use App\Services\Sheets\SheetsException;
use App\Services\Sheets\SpreadsheetInfo;

/**
 * An in-memory SheetsClient, so tests never call Google.
 */
class FakeSheetsClient implements SheetsClient
{
    /**
     * @param  array<string, array<string, list<list<mixed>>>>  $spreadsheets  Rows keyed by tab name, keyed by spreadsheet ID.
     */
    public function __construct(private array $spreadsheets = []) {}

    /**
     * Add or replace the rows of one tab.
     *
     * @param  list<list<mixed>>  $rows
     */
    public function setTab(string $spreadsheetId, string $tabName, array $rows): static
    {
        $this->spreadsheets[$spreadsheetId][$tabName] = $rows;

        return $this;
    }

    public function getSpreadsheet(string $spreadsheetId): SpreadsheetInfo
    {
        return new SpreadsheetInfo($spreadsheetId, array_keys($this->tabs($spreadsheetId)));
    }

    public function getTabValues(string $spreadsheetId, array $tabNames): array
    {
        return array_intersect_key($this->tabs($spreadsheetId), array_flip($tabNames));
    }

    /**
     * @return array<string, list<list<mixed>>>
     */
    private function tabs(string $spreadsheetId): array
    {
        return $this->spreadsheets[$spreadsheetId]
            ?? throw new SheetsException("Google Sheets API error for [{$spreadsheetId}]: Requested entity was not found.");
    }
}
