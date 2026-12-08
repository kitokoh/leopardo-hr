<?php

namespace App\Http\Middleware;

use App\Shared\Models\Language;
use App\Support\I18nCatalog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = self::resolveLocale($request);

        App::setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }

    /**
     * #10442 — rendue publique pour que le renderer d'exceptions rejoue
     * EXACTEMENT la même résolution sur les 404/405, qui sont produits avant
     * ce middleware (déclaré dans le groupe `api`, il ne s'exécute que si une
     * route a été trouvée). Une seule implémentation = pas de dérive possible.
     */
    public static function resolveLocale(Request $request): string
    {
        // 1. Authenticated user preference
        if ($user = $request->user()) {
            $userLocale = $user->preferred_language
                ?? $user->company?->language
                ?? null;

            if ($userLocale && Language::isSupported($userLocale)) {
                return I18nCatalog::normalizeLocale($userLocale);
            }
        }

        // 2. Accept-Language header
        $header = $request->header('Accept-Language', '');
        $lang = I18nCatalog::normalizeLocale($header);

        if (Language::isSupported($lang)) {
            return $lang;
        }

        // 3. Fallback
        return Language::DEFAULT;
    }
}
