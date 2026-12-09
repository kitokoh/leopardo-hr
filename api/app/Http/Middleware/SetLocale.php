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
     * Résout la locale d'une requête : préférence utilisateur → en-tête
     * `Accept-Language` → défaut de l'application.
     *
     * Publique et statique depuis #10442 : le renderer d'exceptions doit
     * rejouer EXACTEMENT cette résolution pour les 404/405, rendus avant que
     * le middleware `SetLocale` (déclaré dans le groupe `api`) ne s'exécute.
     * Une seule implémentation = pas de dérive possible entre les deux chemins.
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
