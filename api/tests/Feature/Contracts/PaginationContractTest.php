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

    /**
     * L'invariant du contrat n'est pas « 1 » mais « jamais 0 » : le DTO
     * retombe sur SON défaut (20, cf. `PaginationDTO::$perPage`) pour toute
     * valeur invalide, exactement comme `Pagination::clamp(0, 20)`.
     * L'assertion précédente (`assertSame(1, …)`) contredisait à la fois le
     * DTO et `PaginationBoundsTest::test_pagination_dto_*` (qui asserte 20)
     * et était donc rouge en permanence.
     */
    public function test_pagination_dto_never_yields_zero(): void
    {
        $dto = \App\Shared\DTOs\PaginationDTO::fromArray(['per_page' => 0]);

        $this->assertSame(20, $dto->perPage);
        $this->assertGreaterThanOrEqual(1, $dto->perPage);
    }

    /**
     * Le vrai risque de la régression #10330 : `per_page=0` atteignant
     * `LengthAwarePaginator` (DivisionByZeroError → 500). Aucune valeur
     * d'entrée ne doit produire un `perPage` nul.
     */
    public function test_pagination_dto_never_yields_zero_for_any_input(): void
    {
        foreach ([0, '0', -1, '-5', '', null, 'abc', 1, 100, 100000] as $input) {
            $dto = \App\Shared\DTOs\PaginationDTO::fromArray(['per_page' => $input]);

            $this->assertGreaterThanOrEqual(1, $dto->perPage, 'per_page='.var_export($input, true));
            $this->assertLessThanOrEqual(Pagination::MAX_PER_PAGE, $dto->perPage);
        }
    }
}
