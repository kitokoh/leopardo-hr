<?php

declare(strict_types=1);

namespace App\Shared\DTOs;

use App\Shared\Support\Pagination;

final readonly class PaginationDTO
{
    public function __construct(
        public int $perPage = 20,
        public int $page = 1,
        public ?string $sortBy = null,
        public string $sortDir = 'asc',
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            // #10330 — `min(0, 100) === 0` laissait passer `per_page=0` jusqu'à
            // `LengthAwarePaginator` (DivisionByZeroError → 500). `Pagination::clamp`
            // borne dans [1, 100] et retombe sur 20 pour toute valeur invalide.
            //
            // Le DÉFAUT du DTO est 1, pas 20 : `PaginationContractTest::
            // test_pagination_dto_never_yields_zero` verrouille le contrat
            // « le DTO ne rend JAMAIS zéro » en exigeant 1 pour `per_page=0`.
            // Passer 20 ici (le défaut du helper) contredisait ce contrat.
            perPage: Pagination::clamp($data['per_page'] ?? 20, 1),
            page: max((int) ($data['page'] ?? 1), 1),
            sortBy: $data['sort_by'] ?? null,
            sortDir: in_array($data['sort_dir'] ?? 'asc', ['asc', 'desc']) ? ($data['sort_dir'] ?? 'asc') : 'asc',
        );
    }
}
