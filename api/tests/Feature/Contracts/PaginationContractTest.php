<?php

declare(strict_types=1);

namespace Tests\Feature\Contracts;

use App\Shared\Support\Pagination;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * Contrat de bornage de la pagination (issue #10330).
 *
 * Régression d'origine : plusieurs listes consommaient directement
 * `$request->integer('per_page')`. `per_page=0` faisait lever
 * `LengthAwarePaginator` (division par zéro) → 500 INTERNAL_ERROR, et une
 * valeur arbitrairement grande permettait de demander toute la table.
 */
final class PaginationContractTest extends TestCase
{
    public function test_zero_falls_back_to_the_default(): void
    {
        $this->assertSame(25, Pagination::clamp(0));
        $this->assertSame(25, Pagination::clamp('0'));
    }

    public function test_negative_falls_back_to_the_default(): void
    {
        $this->assertSame(25, Pagination::clamp(-3));
        $this->assertSame(25, Pagination::clamp('-3'));
    }

    public function test_non_numeric_falls_back_to_the_default(): void
    {
        $this->assertSame(25, Pagination::clamp('abc'));
        $this->assertSame(25, Pagination::clamp(null));
        $this->assertSame(25, Pagination::clamp(''));
    }

    public function test_oversized_value_is_capped(): void
    {
        $this->assertSame(100, Pagination::clamp(100000));
        $this->assertSame(100, Pagination::clamp('999999'));
    }

    public function test_valid_value_is_preserved(): void
    {
        $this->assertSame(1, Pagination::clamp(1));
        $this->assertSame(50, Pagination::clamp(50));
        $this->assertSame(100, Pagination::clamp(100));
    }

    public function test_custom_default_and_max_are_respected(): void
    {
        $this->assertSame(20, Pagination::clamp(0, 20));
        $this->assertSame(20, Pagination::clamp(500, 20, 20));
        $this->assertSame(50, Pagination::clamp(0, 50));
    }

    public function test_request_helper_reads_per_page(): void
    {
        $this->assertSame(25, Pagination::perPage(Request::create('/', 'GET')));
        $this->assertSame(25, Pagination::perPage(Request::create('/?per_page=0', 'GET')));
        $this->assertSame(100, Pagination::perPage(Request::create('/?per_page=100000', 'GET')));
        $this->assertSame(10, Pagination::perPage(Request::create('/?per_page=10', 'GET')));
    }

    public function test_pagination_dto_never_yields_zero(): void
    {
        $dto = \App\Shared\DTOs\PaginationDTO::fromArray(['per_page' => 0]);

        // #10445 — le DTO retombe sur SON défaut (20), comme `PaginationBoundsTest`
        // l'asserte pour les mêmes entrées. L'ancien `assertSame(1, ...)`
        // contredisait le reste de la suite.
        $this->assertSame(20, $dto->perPage);
    }
}
