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
            perPage: Pagination::clamp($data['per_page'] ?? 20, 20),
            page: max((int) ($data['page'] ?? 1), 1),
            sortBy: $data['sort_by'] ?? null,
            sortDir: in_array($data['sort_dir'] ?? 'asc', ['asc', 'desc']) ? ($data['sort_dir'] ?? 'asc') : 'asc',
        );
    }
}
