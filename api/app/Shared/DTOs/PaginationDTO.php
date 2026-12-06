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
            perPage: Pagination::clamp($data['per_page'] ?? null, 20),
            page: max((int) ($data['page'] ?? 1), 1),
            sortBy: $data['sort_by'] ?? null,
            sortDir: in_array($data['sort_dir'] ?? 'asc', ['asc', 'desc']) ? ($data['sort_dir'] ?? 'asc') : 'asc',
        );
    }
}
