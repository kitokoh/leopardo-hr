<?php

declare(strict_types=1);

namespace App\Core\Http\Contracts;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

interface AuthorizedWriteReplay
{
    /** @param  Closure(): JsonResponse  $write */
    public function runAfterAuthorization(Request $request, Closure $write): JsonResponse;
}
