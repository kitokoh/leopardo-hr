<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Support;

/**
 * Signature des codes de billet (verticale EVENTS, #10285).
 *
 * ## Pourquoi signer plutot que faire confiance au code
 *
 * Un code de billet est imprime, photographie, partage. Si le controleur se
 * contentait de chercher le code en base, n'importe qui pourrait fabriquer
 * un code plausible : la base repondrait « inconnu » — ce qui est correct,
 * mais coute une requete par tentative et transforme la surface de scan en
 * oracle d'enumeration. La signature HMAC tranche AVANT toute lecture :
 * un code non signe n'est jamais cherche.
 *
 * ## Ce que la signature ne remplace pas
 *
 * Elle prouve l'ORIGINE du code, pas son droit d'entree : un billet annule
 * ou deja scanne porte une signature valide. La signature filtre les
 * contrefacons, la base decide l'admission — les deux sont necessaires.
 *
 * La cle derive de `APP_KEY` : pas de nouveau secret a distribuer, et une
 * rotation d'`APP_KEY` invalide les billets emis, ce qui est le comportement
 * souhaite (mieux vaut un scan refuse qu'un billet forge accepte).
 */
final class TicketSigner
{
    /** Longueur de la signature tronquee (base32 sans ambiguite). */
    private const SIGNATURE_LENGTH = 10;

    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * Signature d'un code de billet pour un evenement donne.
     *
     * L'identifiant d'evenement entre dans la charge : un billet signe pour
     * l'evenement A ne peut pas etre rejoue sur l'evenement B, meme si les
     * deux appartiennent au meme tenant.
     */
    public static function sign(string $ticketCode, int $eventId): string
    {
        return substr(self::encode(self::digest($ticketCode, $eventId)), 0, self::SIGNATURE_LENGTH);
    }

    /** Verifie une signature en temps constant. */
    public static function verify(string $ticketCode, int $eventId, string $signature): bool
    {
        $expected = self::sign($ticketCode, $eventId);

        return hash_equals($expected, strtoupper(trim($signature)));
    }

    /**
     * Charge du QR : `code.signature`.
     *
     * Le format reste lisible par un lecteur generique (deux champs separes
     * par un point), ce qui permet a un organisateur de saisir la valeur a
     * la main si le scan echoue.
     */
    public static function payload(string $ticketCode, int $eventId): string
    {
        return $ticketCode.'.'.self::sign($ticketCode, $eventId);
    }

    /**
     * Decoupe une charge QR en [code, signature].
     *
     * @return array{0: string, 1: string}|null  null si la charge est malformee
     */
    public static function parse(string $payload): ?array
    {
        $parts = explode('.', trim($payload));

        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            return null;
        }

        return [$parts[0], $parts[1]];
    }

    private static function digest(string $ticketCode, int $eventId): string
    {
        $key = (string) config('app.key', 'leopardo-events');

        return hash_hmac('sha256', $eventId.'|'.strtoupper(trim($ticketCode)), $key, true);
    }

    /** Encodage base32 sans caracteres confondables, sans dependance externe. */
    private static function encode(string $binary): string
    {
        $bits = '';
        $out = '';

        foreach (str_split($binary) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        foreach (str_split($bits, 5) as $chunk) {
            if (strlen($chunk) < 5) {
                break;
            }

            $out .= self::ALPHABET[bindec($chunk) % 32];
        }

        return $out;
    }
}
