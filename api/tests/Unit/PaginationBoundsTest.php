<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Shared\DTOs\PaginationDTO;
use App\Shared\Support\Pagination;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;

/**
 * #10330 — `per_page` non borné.
 *
 * Audit API 2026-12-06 : `->paginate((int) $request->integer('per_page', 25))`
 * laissait passer `per_page=0` jusqu'à `LengthAwarePaginator`, qui calcule
 * `ceil($total / 0)` → `DivisionByZeroError` → 500 INTERNAL_ERROR. Et
 * `per_page=100000` demandait toute la table en une requête.
 *
 * `Pagination::perPage()` borne désormais dans `[1, 100]` et retombe sur le
 * défaut pour toute valeur absente, non numérique ou `< 1`.
 */
final class PaginationBoundsTest extends TestCase
{
    public function test_zero_falls_back_to_default_instead_of_dividing_by_zero(): void
    {
        $this->assertSame(25, Pagination::perPage($this->request(['per_page' => '0']), 25));
        $this->assertSame(20, Pagination::perPage($this->request(['per_page' => 0]), 20));
    }

    public function test_negative_and_non_numeric_fall_back_to_default(): void
    {
        $this->assertSame(25, Pagination::perPage($this->request(['per_page' => '-5']), 25));
        $this->assertSame(25, Pagination::perPage($this->request(['per_page' => 'abc']), 25));
        $this->assertSame(25, Pagination::perPage($this->request(['per_page' => '']), 25));
    }

    public function test_absent_parameter_uses_default(): void
    {
        $this->assertSame(25, Pagination::perPage($this->request([]), 25));
        $this->assertSame(50, Pagination::perPage($this->request([]), 50));
    }

    public function test_value_above_ceiling_is_clamped(): void
    {
        $this->assertSame(Pagination::MAX_PER_PAGE, Pagination::perPage($this->request(['per_page' => '100000']), 25));
        $this->assertSame(100, Pagination::perPage($this->request(['per_page' => 101]), 25));
    }

    public function test_valid_value_is_preserved(): void
    {
        $this->assertSame(1, Pagination::perPage($this->request(['per_page' => '1']), 25));
        $this->assertSame(42, Pagination::perPage($this->request(['per_page' => '42']), 25));
        $this->assertSame(100, Pagination::perPage($this->request(['per_page' => '100']), 25));
    }

    public function test_default_itself_is_bounded(): void
    {
        // Un appelant qui passerait un défaut absurde ne doit pas rouvrir la faille.
        $this->assertSame(1, Pagination::perPage($this->request([]), 0));
        $this->assertSame(100, Pagination::perPage($this->request([]), 5000));
    }

    public function test_pagination_dto_bounds_per_page(): void
    {
        $this->assertSame(20, PaginationDTO::fromArray(['per_page' => 0])->perPage);
        $this->assertSame(20, PaginationDTO::fromArray(['per_page' => -3])->perPage);
        $this->assertSame(100, PaginationDTO::fromArray(['per_page' => 100000])->perPage);
        $this->assertSame(35, PaginationDTO::fromArray(['per_page' => 35])->perPage);
        $this->assertSame(20, PaginationDTO::fromArray([])->perPage);
    }

    /**
     * @param  array<string, mixed>  $query
     */
    private function request(array $query): Request
    {
        return Request::create('/api/v1/test', 'GET', $query);
    }
}
