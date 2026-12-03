<?php

namespace App\Services\Sheets;

use Google\Service\Exception as GoogleServiceException;
use Google\Service\Sheets;
use Google\Service\Sheets\Sheet;
use Google\Service\Sheets\ValueRange;

class GoogleSheetsClient implements SheetsClient
{
    public function __construct(private readonly Sheets $sheets) {}

    public function getSpreadsheet(string $spreadsheetId): SpreadsheetInfo
    {
        try {
            $spreadsheet = $this->sheets->spreadsheets->get($spreadsheetId, [
                'fields' => 'properties.title,sheets.properties.title',
            ]);
        } catch (GoogleServiceException $exception) {
            throw $this->wrap($spreadsheetId, $exception);
        }

        return new SpreadsheetInfo(
            (string) $spreadsheet->getProperties()->getTitle(),
            array_map(fn (Sheet $sheet): string => $sheet->getProperties()->getTitle(), $spreadsheet->getSheets()),
        );
    }

    /**
     * Unknown tab names are filtered out first, because one unknown range makes Google reject the whole batch.
     */
    public function getTabValues(string $spreadsheetId, array $tabNames): array
    {
        $existingTabNames = array_values(array_intersect(
            $tabNames,
            $this->getSpreadsheet($spreadsheetId)->tabNames,
        ));

        if ($existingTabNames === []) {
            return [];
        }

        try {
            $response = $this->sheets->spreadsheets_values->batchGet($spreadsheetId, [
                'ranges' => array_map($this->rangeForTab(...), $existingTabNames),
                'valueRenderOption' => 'UNFORMATTED_VALUE',
                'dateTimeRenderOption' => 'FORMATTED_STRING',
            ]);
        } catch (GoogleServiceException $exception) {
            throw $this->wrap($spreadsheetId, $exception);
        }

        $values = [];

        foreach ($response->getValueRanges() as $index => $valueRange) {
            /** @var ValueRange $valueRange */
            $values[$existingTabNames[$index]] = $this->padRows($valueRange->getValues() ?? []);
        }

        return $values;
    }

    /**
     * A whole-tab A1 range. The name is quoted, with single quotes doubled.
     */
    private function rangeForTab(string $tabName): string
    {
        return "'".str_replace("'", "''", $tabName)."'";
    }

    /**
     * Pad every row with empty strings to the width of the widest row.
     *
     * @param  list<list<mixed>>  $rows
     * @return list<list<mixed>>
     */
    private function padRows(array $rows): array
    {
        $width = max([0, ...array_map(count(...), $rows)]);

        return array_map(fn (array $row): array => array_pad($row, $width, ''), $rows);
    }

    /**
     * Google's getMessage() is the whole JSON response body; the readable text is in the first error.
     */
    private function wrap(string $spreadsheetId, GoogleServiceException $exception): SheetsException
    {
        $message = $exception->getErrors()[0]['message'] ?? $exception->getMessage();

        return new SheetsException("Google Sheets API error for [{$spreadsheetId}]: {$message}", $exception->getCode(), $exception);
    }
}
