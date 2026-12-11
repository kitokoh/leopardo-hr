<?php

declare(strict_types=1);

namespace Tests\Support\Fixtures;

use App\Modules\Paiements\Domain\DTOs\CashInRequest;
use App\Modules\Paiements\Domain\DTOs\RailResult;
use App\Modules\Paiements\Infrastructure\Services\Rails\SimulatorRail;
use RuntimeException;

final class CountingCashInSimulator extends SimulatorRail
{
    public function __construct(private readonly string $marker) {}

    public function initierCashIn(CashInRequest $request): RailResult
    {
        if (file_put_contents($this->marker, "cash-in\n", FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException('Could not record the simulator invocation.');
        }

        return parent::initierCashIn($request);
    }
}
