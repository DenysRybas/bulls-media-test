<?php

namespace Tests\Unit\Services\Import;

use App\Services\Import\HeaderResolver;
use PHPUnit\Framework\TestCase;

class HeaderResolverTest extends TestCase
{
    public function test_finds_columns_by_header_name_whatever_their_position(): void
    {
        $headerRow = ['Date', 'Amount', 'Product Name', 'Discount', 'Price', 'Order ID'];

        $resolution = (new HeaderResolver)->resolve($headerRow, ['Order ID', 'Price', 'Date']);

        $this->assertSame(['Order ID' => 5, 'Price' => 4, 'Date' => 0], $resolution->indexes);
        $this->assertSame([], $resolution->missing);
        $this->assertSame([], $resolution->duplicated);
    }

    public function test_matches_headers_ignoring_case_and_surrounding_or_repeated_whitespace(): void
    {
        $headerRow = ['ORDER ID', " Product \u{00A0} Name ", "Unit\tPrice"];

        $resolution = (new HeaderResolver)->resolve($headerRow, ['order id', 'Product Name', 'unit price']);

        $this->assertSame(['order id' => 0, 'Product Name' => 1, 'unit price' => 2], $resolution->indexes);
    }

    public function test_reports_source_columns_missing_from_the_header_row(): void
    {
        $resolution = (new HeaderResolver)->resolve(['Order ID', '', 'Price'], ['Order ID', 'Discount']);

        $this->assertSame(['Order ID' => 0], $resolution->indexes);
        $this->assertSame(['Discount'], $resolution->missing);
    }

    public function test_uses_the_first_of_duplicated_headers_and_reports_the_duplicate(): void
    {
        $resolution = (new HeaderResolver)->resolve(['Price', 'Order ID', 'price '], ['Price', 'Order ID']);

        $this->assertSame(['Price' => 0, 'Order ID' => 1], $resolution->indexes);
        $this->assertSame(['Price'], $resolution->duplicated);
    }

    public function test_matches_numeric_header_cells(): void
    {
        $resolution = (new HeaderResolver)->resolve(['Region', 2026], ['2026']);

        $this->assertSame(['2026' => 1], $resolution->indexes);
    }
}
