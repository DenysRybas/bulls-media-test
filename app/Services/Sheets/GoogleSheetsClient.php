<?php

namespace App\Services\Sheets;

use App\Dto\SpreadsheetInfoDto;
use Closure;
use Google\Exception as GoogleException;
use Google\Service\Exception as GoogleServiceException;
use Google\Service\Sheets;
use Google\Service\Sheets\Sheet;
use Google\Service\Sheets\ValueRange;
use GuzzleHttp\Exception\GuzzleException;
use LogicException;

class GoogleSheetsClient implements SheetsClient
{
    private ?Sheets $sheets = null;

    /**
     * @param  Closure(): Sheets  $makeSheets  Builds the authenticated service on first use, so a missing or
     *                                         invalid key fails the import run instead of resolving this client.
     */
    public function __construct(private readonly Closure $makeSheets) {}

    public function getSpreadsheet(string $spreadsheetId): SpreadsheetInfoDto
    {
        $spreadsheet = $this->request($spreadsheetId, static fn (Sheets $sheets) => $sheets->spreadsheets->get($spreadsheetId, [
            'fields' => 'properties.title,sheets.properties.title',
        ]));

        return new SpreadsheetInfoDto(
            (string) $spreadsheet->getProperties()->getTitle(),
            array_map(static fn (Sheet $sheet): string => $sheet->getProperties()->getTitle(), $spreadsheet->getSheets()),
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

        $response = $this->request($spreadsheetId, fn (Sheets $sheets) => $sheets->spreadsheets_values->batchGet($spreadsheetId, [
            'ranges' => array_map($this->rangeForTab(...), $existingTabNames),
            'valueRenderOption' => 'UNFORMATTED_VALUE',
            'dateTimeRenderOption' => 'FORMATTED_STRING',
        ]));

        $values = [];

        foreach ($response->getValueRanges() as $index => $valueRange) {
            /** @var ValueRange $valueRange */
            $values[$existingTabNames[$index]] = $this->padRows($valueRange->getValues() ?? []);
        }

        return $values;
    }

    /**
     * Run an API request, turning credential, API and network failures into a SheetsException.
     *
     * @template TResult
     *
     * @param  Closure(Sheets): TResult  $request
     * @return TResult
     *
     * @throws SheetsException
     */
    private function request(string $spreadsheetId, Closure $request): mixed
    {
        try {
            $this->sheets ??= ($this->makeSheets)();
        } catch (GoogleException|LogicException $exception) {
            throw new SheetsException('Could not load the Google credentials: '.$exception->getMessage(), previous: $exception);
        }

        try {
            return $request($this->sheets);
        } catch (GoogleServiceException $exception) {
            $message = $exception->getErrors()[0]['message'] ?? $exception->getMessage();
        } catch (GuzzleException $exception) {
            $message = $exception->getMessage();
        }

        throw new SheetsException("Google Sheets API error for [{$spreadsheetId}]: {$message}", $exception->getCode(), $exception);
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

        return array_map(static fn (array $row): array => array_pad($row, $width, ''), $rows);
    }
}
