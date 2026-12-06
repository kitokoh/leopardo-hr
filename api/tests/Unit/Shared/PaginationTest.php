<?php

declare(strict_types=1);

namespace Tests\Unit\Shared;

use App\Shared\DTOs\PaginationDTO;
use App\Shared\Support\Pagination;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * #10330 — bornage de `per_page`.
 *
 * Deux défauts mesurés sur `main` : `per_page=0` produisait un 500
 * (`DivisionByZeroError` dans `LengthAwarePaginator`) et `per_page=100000`
 * demandait toute la table. `Pagination::clamp()` borne dans `[1, 100]` et
 * retombe sur le défaut pour toute entrée non numérique ou `< 1`.
 */
class PaginationTest extends TestCase
{
    public function test_zero_falls_back_to_the_default_instead_of_dividing_by_zero(): void
    {
        $this->assertSame(25, Pagination::clamp(0));
        $this->assertSame(20, Pagination::clamp('0', 20));
    }

    public function test_negative_and_non_numeric_values_fall_back_to_the_default(): void
    {
        $this->assertSame(25, Pagination::clamp(-3));
        $this->assertSame(25, Pagination::clamp('abc'));
        $this->assertSame(25, Pagination::clamp(null));
        $this->assertSame(25, Pagination::clamp(''));
        $this->assertSame(25, Pagination::clamp(true));
    }

    public function test_values_above_the_ceiling_are_capped(): void
    {
        $this->assertSame(100, Pagination::clamp(100000));
        $this->assertSame(100, Pagination::clamp('999999'));
    }

    public function test_values_inside_the_range_are_kept(): void
    {
        $this->assertSame(1, Pagination::clamp(1));
        $this->assertSame(50, Pagination::clamp('50'));
        $this->assertSame(100, Pagination::clamp(100));
    }

    public function test_the_default_itself_is_bounded(): void
    {
        $this->assertSame(1, Pagination::clamp(0, 0));
        $this->assertSame(100, Pagination::clamp(0, 5000));
    }

    public function test_per_page_reads_the_request(): void
    {
        $this->assertSame(25, Pagination::perPage(Request::create('/x', 'GET')));
        $this->assertSame(25, Pagination::perPage(Request::create('/x?per_page=0', 'GET')));
        $this->assertSame(100, Pagination::perPage(Request::create('/x?per_page=100000', 'GET')));
        $this->assertSame(15, Pagination::perPage(Request::create('/x?per_page=15', 'GET')));
        $this->assertSame(50, Pagination::perPage(Request::create('/x', 'GET'), 50));
    }

    public function test_pagination_dto_no_longer_accepts_zero(): void
    {
        $this->assertSame(20, PaginationDTO::fromArray(['per_page' => 0])->perPage);
        $this->assertSame(20, PaginationDTO::fromArray(['per_page' => -5])->perPage);
        $this->assertSame(100, PaginationDTO::fromArray(['per_page' => 100000])->perPage);
        $this->assertSame(30, PaginationDTO::fromArray(['per_page' => 30])->perPage);
    }
}
