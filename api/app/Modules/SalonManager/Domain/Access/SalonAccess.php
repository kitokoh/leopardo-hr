<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Domain\Access;

use App\Core\Auth\Domain\Models\Employee;
use App\Modules\SalonManager\Domain\Models\SalonStaff;

/**
 * Socle RBAC SalonManager — SALON-001.
 *
 * Rôles (calqués sur HealthAccess, même doctrine deny-by-default) :
 *   - Direction : manager avec `manager_role` principal|rh, ou manager sans
 *     sous-rôle (le gérant du salon). Gestion complète.
 *   - Collaborateur : employé lié à une fiche `salon_staff` active. Son agenda,
 *     ses rendez-vous, lecture des clients qu'il reçoit.
 *   - Accueil : rôle `assistant` dans `salon_staff` — clients, agenda complet,
 *     encaissement. Jamais la configuration tarifaire.
 *
 * Un employé sans fiche `salon_staff` et sans rôle de direction n'a AUCUN accès
 * (403) : l'appartenance au tenant ne suffit pas à voir l'agenda d'un salon.
 */
final class SalonAccess
{
    /**
     * Direction / gérance du salon (gestion complète).
     */
    public static function isAdmin(Employee $actor): bool
    {
        if (! $actor->isManager()) {
            return false;
        }

        $role = $actor->manager_role;

        return $role === null || in_array($role, ['principal', 'rh'], true);
    }

    /**
     * Collaborateur actif du salon (fiche `salon_staff` liée à l'employé).
     */
    public static function isPractitioner(Employee $actor): bool
    {
        return self::staffId($actor) !== null;
    }

    /**
     * Identifiant de la fiche collaborateur de l'acteur (null si aucune).
     */
    public static function staffId(Employee $actor): ?int
    {
        /** @var int|string|null $id */
        $id = SalonStaff::query()
            ->where('company_id', $actor->company_id)
            ->where('employee_id', $actor->id)
            ->where('active', true)
            ->value('id');

        return $id === null ? null : (int) $id;
    }

    /**
     * Accueil / assistanat : peut tenir l'agenda de tout le salon.
     */
    public static function isReception(Employee $actor): bool
    {
        return SalonStaff::query()
            ->where('company_id', $actor->company_id)
            ->where('employee_id', $actor->id)
            ->where('active', true)
            ->where('role', SalonStaff::ROLE_ASSISTANT)
            ->exists();
    }

    /**
     * Peut gérer l'agenda de TOUT le salon (direction ou accueil).
     */
    public static function managesAgenda(Employee $actor): bool
    {
        return self::isAdmin($actor) || self::isReception($actor);
    }
}
