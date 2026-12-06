<?php

declare(strict_types=1);

namespace App\Modules\Events\Domain\Support;

use Illuminate\Support\Str;

/**
 * Generateurs de references et de slugs de la verticale EVENTS (#10284).
 *
 * Toutes les references sont SANS AMBIGUITE a la lecture au telephone :
 * l'alphabet exclut `I`, `O`, `0` et `1` — un controleur qui lit un code a
 * voix haute sur le parking ne doit pas hesiter entre « zero » et « O ».
 */
final class EventReference
{
    /** Alphabet sans caracteres confondables (I/O/0/1 retires). */
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /** Reference de commande publique : `EV-2026-A7K2QX`. */
    public static function order(): string
    {
        return 'EV-'.now()->format('Y').'-'.self::random(6);
    }

    /** Code de billet : `BT-` + 10 caracteres (imprime sur le billet). */
    public static function ticket(): string
    {
        return 'BT-'.self::random(10);
    }

    /** Reference de commande interne d'un prestataire. */
    public static function vendor(): string
    {
        return 'PR-'.self::random(6);
    }

    /**
     * Slug public d'evenement.
     *
     * Le slug part du titre (lisible, partageable, bon pour le referencement)
     * puis ajoute un suffixe aleatoire : sans lui, deux mariages « Sophie et
     * Julien » la meme annee se disputeraient le meme slug, et un slug
     * devinable rendrait les brouillons enumerables.
     */
    public static function slug(string $title): string
    {
        $base = Str::slug($title);

        if ($base === '') {
            $base = 'evenement';
        }

        $base = Str::limit($base, 60, '');

        return $base.'-'.strtolower(self::random(6));
    }

    /** Cle d'idempotence de repli quand le client n'en fournit pas. */
    public static function idempotencyKey(): string
    {
        return 'evt_'.Str::uuid()->toString();
    }

    private static function random(int $length): string
    {
        $max = strlen(self::ALPHABET) - 1;
        $out = '';

        for ($i = 0; $i < $length; $i++) {
            $out .= self::ALPHABET[random_int(0, $max)];
        }

        return $out;
    }
}
