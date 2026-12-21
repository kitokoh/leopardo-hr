<?php

declare(strict_types=1);

namespace App\Core\Auth\Domain\Contracts;

interface VerinoxMailSettings
{
    public function ready(): bool;

    public function consoleReady(): bool;

    public function link(string $path): string;
}
