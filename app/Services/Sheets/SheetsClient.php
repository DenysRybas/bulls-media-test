<?php

namespace App\Services\Sheets;

use App\Dto\SpreadsheetInfoDto;

interface SheetsClient
{
    /**
     * Read a spreadsheet's title and the names of its tabs.
     *
     * @throws SheetsException When the spreadsheet does not exist or cannot be read.
     */
    public function getSpreadsheet(string $spreadsheetId): SpreadsheetInfoDto;

    /**
     * Read every cell of the given tabs in one request.
     *
     * Values are returned unformatted (numbers stay numbers), dates as formatted strings.
     * Every row of a tab is padded with empty strings to the width of its widest row,
     * because Google drops trailing empty cells. Tabs that do not exist in the
     * spreadsheet are left out of the result instead of failing the whole call.
     *
     * @param  list<string>  $tabNames
     * @return array<string, list<list<mixed>>> Rows keyed by tab name, in the order requested.
     *
     * @throws SheetsException When the spreadsheet does not exist or cannot be read.
     */
    public function getTabValues(string $spreadsheetId, array $tabNames): array;
}
