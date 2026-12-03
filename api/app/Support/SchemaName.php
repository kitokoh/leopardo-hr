<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * Validation centralisée des noms de schéma PostgreSQL (#10137).
 *
 * Avant ce helper, la validation d'un nom de schéma avant un `SET search_path`
 * était dupliquée dans au moins huit fichiers, avec des variantes
 * incompatibles :
 *
 *   - `AuthService::isSafeSchemaName`            → /^[A-Za-z_][A-Za-z0-9_]*$/
 *   - `TenantContextService::isSafeSchemaName`   → /^[A-Za-z_][A-Za-z0-9_]*$/
 *   - `TwoFactorAuthService` (inline)            → /^[A-Za-z_][A-Za-z0-9_]*$/
 *   - `PasswordResetController::isSafeSchemaName`→ /^[a-z][a-z0-9_]*$/
 *   - `TenantMiddleware::isSafeSchemaName`       → /^[A-Za-z_][A-Za-z0-9_]*$/
 *   - `EmployeeEmailLookupService::isSafeSchemaName` → /^[A-Za-z_][A-Za-z0-9_]*$/
 *   - `TradePublicProfileController` (inline)    → /^[A-Za-z_][A-Za-z0-9_]*$/
 *   - `Company::getSafeSearchPath`               → /^[a-z_][a-z0-9_]*$/
 *
 * Une divergence entre ces variantes est un risque d'injection SQL : le nom
 * de schéma finit dans un `SET search_path`, et une variante permissive
 * laisserait passer un identifiant malveillant. Ce helper est désormais le
 * seul point de validation.
 *
 * La règle retenue est la plus stricte des variantes existantes : identifiant
 * PostgreSQL non quoté, minuscules, chiffres et underscore, commençant par une
 * lettre ou un underscore. Les schémas du produit (`public`,
 * `shared_tenants`) la respectent tous.
 */
final class SchemaName
{
    /**
     * Identifiant PostgreSQL non quoté : `[a-z_][a-z0-9_]*`.
     *
     * Volontairement plus strict que la grammaire PostgreSQL (qui autorise les
     * majuscules et les caractères Unicode) : aucun schéma du produit n'en a
     * besoin, et restreindre réduit la surface d'injection.
     */
    public const PATTERN = '/^[a-z_][a-z0-9_]*$/';

    /**
     * Longueur maximale d'un identifiant PostgreSQL (NAMEDATALEN - 1).
     */
    public const MAX_LENGTH = 63;

    /**
     * Le nom est-il un identifiant de schéma sûr ?
     */
    public static function isValid(string $schema): bool
    {
        if ($schema === '' || strlen($schema) > self::MAX_LENGTH) {
            return false;
        }

        return preg_match(self::PATTERN, $schema) === 1;
    }

    /**
     * Valide un nom de schéma ou lève une exception explicite.
     *
     * Fail-closed : on ne retombe jamais silencieusement sur un schéma par
     * défaut, car un repli silencieux sur `shared_tenants` ferait lire/écrire
     * les données d'un autre tenant dans le mauvais schéma (cf. #8055).
     *
     * @throws InvalidArgumentException si le nom n'est pas un identifiant sûr.
     */
    public static function assertValid(string $schema): string
    {
        if (! self::isValid($schema)) {
            throw new InvalidArgumentException(sprintf(
                'Nom de schéma invalide : %s. Identifiant PostgreSQL attendu (%s).',
                $schema === '' ? '(vide)' : $schema,
                self::PATTERN,
            ));
        }

        return $schema;
    }

    /**
     * Construit une valeur `search_path` sûre à partir d'une liste de schémas.
     *
     * Chaque nom est validé puis quoté ; le résultat est destiné à être passé
     * en paramètre à `set_config('search_path', ?, false)` — jamais interpolé
     * dans un `SET search_path` (voir SearchPathGuard::set()).
     *
     * @param  list<string>  $schemas
     */
    public static function toSearchPath(array $schemas): string
    {
        if ($schemas === []) {
            throw new InvalidArgumentException('search_path vide : au moins un schéma est requis.');
        }

        return implode(',', array_map(
            static fn (string $schema): string => '"'.self::assertValid($schema).'"',
            $schemas,
        ));
    }
}
