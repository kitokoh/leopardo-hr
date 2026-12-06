<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Exceptions;

use App\Shared\Exceptions\DomainException;

/**
 * Exception metier de la verticale EVENTS (#10284).
 *
 * Chaque fabrique porte un CODE STABLE expose au client par le renderer de
 * `bootstrap/app.php` sous la forme `{error, message, localized_message}`.
 * Le renderer ne passe AUCUN parametre a `__()` : une traduction de code ne
 * doit donc jamais contenir de placeholder — le message francais detaille
 * de l'exception reste interne (journal), et le client recoit la traduction
 * du code, sans valeur injectee.
 *
 * Les codes sont prefixes `EVENT_` pour etre distinguables sans lire le
 * statut HTTP.
 */
final class EventException extends DomainException
{
    public static function notFound(): self
    {
        return new self('Evenement introuvable.', 404, 'EVENT_NOT_FOUND');
    }

    public static function ticketTypeNotFound(): self
    {
        return new self('Type de billet introuvable.', 404, 'EVENT_TICKET_TYPE_NOT_FOUND');
    }

    public static function orderNotFound(): self
    {
        return new self('Commande introuvable.', 404, 'EVENT_ORDER_NOT_FOUND');
    }

    public static function ticketNotFound(): self
    {
        return new self('Billet introuvable.', 404, 'EVENT_TICKET_NOT_FOUND');
    }

    public static function guestNotFound(): self
    {
        return new self('Invite introuvable.', 404, 'EVENT_GUEST_NOT_FOUND');
    }

    public static function taskNotFound(): self
    {
        return new self('Tache introuvable.', 404, 'EVENT_TASK_NOT_FOUND');
    }

    public static function budgetLineNotFound(): self
    {
        return new self('Ligne de budget introuvable.', 404, 'EVENT_BUDGET_LINE_NOT_FOUND');
    }

    public static function vendorNotFound(): self
    {
        return new self('Prestataire introuvable.', 404, 'EVENT_VENDOR_NOT_FOUND');
    }

    /**
     * Transition refusee par la machine a etats.
     *
     * Les deux etats sont nommes : « transition invalide » sans eux oblige
     * l'appelant a rejouer la requete pour savoir ou il en etait.
     */
    public static function invalidTransition(string $from, string $to): self
    {
        return new self(
            sprintf('Transition d\'evenement invalide : %s -> %s.', $from, $to),
            409,
            'EVENT_INVALID_TRANSITION',
        );
    }

    /** L'evenement n'est plus editable (archive ou annule). */
    public static function notEditable(string $status): self
    {
        return new self(
            sprintf('Evenement en statut %s : modification refusee.', $status),
            409,
            'EVENT_NOT_EDITABLE',
        );
    }

    /**
     * Publication impossible : il manque de quoi rendre une page publique
     * honnete (titre, date de debut, et un moyen de participer).
     */
    public static function notPublishable(string $reason): self
    {
        return new self('Publication impossible : '.$reason, 422, 'EVENT_NOT_PUBLISHABLE');
    }

    /** Plus assez de places pour la quantite demandee. */
    public static function insufficientSeats(int $remaining): self
    {
        return new self(
            sprintf('Places insuffisantes : %d restante(s).', $remaining),
            409,
            'EVENT_INSUFFICIENT_SEATS',
        );
    }

    /** Quantite hors des bornes du type de billet (min / max par commande). */
    public static function invalidQuantity(string $reason): self
    {
        return new self('Quantite invalide : '.$reason, 422, 'EVENT_INVALID_QUANTITY');
    }

    /** La billetterie est fermee (evenement non publie, ou fenetre de vente close). */
    public static function salesClosed(string $reason): self
    {
        return new self('Billetterie fermee : '.$reason, 409, 'EVENT_SALES_CLOSED');
    }

    /** Un billet gratuit ne peut pas etre « paye » par un moyen de paiement. */
    public static function paymentNotSupported(): self
    {
        return new self(
            'Le paiement en ligne n\'est pas configure pour cet evenement : choisissez le reglement sur place.',
            409,
            'EVENT_PAYMENT_NOT_SUPPORTED',
        );
    }

    /**
     * Suppression refusee : des commandes payees existent.
     *
     * On n'efface pas une recette. L'organisateur archive l'evenement, ce
     * qui retire la page publique sans detruire la comptabilite.
     */
    public static function notDeletable(int $paidOrders): self
    {
        return new self(
            sprintf('%d commande(s) payee(s) : archivez l\'evenement au lieu de le supprimer.', $paidOrders),
            409,
            'EVENT_NOT_DELETABLE',
        );
    }

    /** Aucune place restante sur l'evenement (capacite atteinte). */
    public static function capacityReached(): self
    {
        return new self('Capacite de l\'evenement atteinte.', 409, 'EVENT_CAPACITY_REACHED');
    }

    /** Role insuffisant (deny-by-default). */
    public static function roleRequired(string $permission): self
    {
        return new self(
            sprintf('Droit requis : %s.', $permission),
            403,
            'EVENT_ROLE_REQUIRED',
        );
    }

    /** Le module est coupe pour ce tenant : 404 uniforme sur la surface publique. */
    public static function moduleDisabled(): self
    {
        return new self('Service indisponible.', 404, 'EVENT_MODULE_DISABLED');
    }

    /** Le code de billet est refuse par la signature (jamais de detail). */
    public static function invalidTicketCode(): self
    {
        return new self('Billet invalide.', 404, 'EVENT_TICKET_CODE_INVALID');
    }
}
