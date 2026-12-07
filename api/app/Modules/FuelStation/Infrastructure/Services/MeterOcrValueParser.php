<?php

declare(strict_types=1);

namespace App\Modules\FuelStation\Infrastructure\Services;

/**
 * Conversion stricte d'une valeur de compteur lue par OCR en unites mineures
 * entieres (echelle du compteur).
 *
 * Extrait de `MeterOcrService` pour ramener ce service sous le budget de
 * 25 Ko du Module Structure Validator (#9977) : la conversion est une regle
 * pure, sans dependance a la base ni a la file, et se teste isolement.
 *
 * - int : valeur entiere (aucune decimale) ;
 * - string : decimale exacte (`1234.56`), jamais d'exposant ;
 * - float : repris via sa representation JSON (round-trip le plus court),
 *   puis decimale exacte.
 *
 * Rejet (null -> INVALID_OCR_VALUE) : valeur absente/non numerique/non
 * finie/non positive, plus de decimales que precision_scale, ou hors
 * bornes [1, 99999999999999] unites mineures.
 */
final class MeterOcrValueParser
{
    /** Borne haute d'un releve en unites mineures (parite StoreMeterReadingRequest). */
    public const MAX_READING_VALUE_MINOR = 99999999999999;

    public function toMinorUnits(mixed $value, int $scale): ?int
    {
        if (is_int($value)) {
            $decimal = (string) $value;
        } elseif (is_string($value)) {
            $decimal = trim($value);
        } elseif (is_float($value)) {
            if (! is_finite($value)) {
                return null;
            }

            // json_encode produit la representation decimale la plus courte
            // qui encode fidelement le flottant (ex. 1234.56 -> "1234.56").
            $encoded = json_encode($value);
            $decimal = is_string($encoded) ? $encoded : null;

            if ($decimal === null) {
                return null;
            }
        } else {
            return null;
        }

        if (preg_match('/^([0-9]+)(?:\.([0-9]+))?$/', $decimal, $matches) !== 1) {
            return null;
        }

        $intPart = ltrim($matches[1], '0');
        $intPart = $intPart === '' ? '0' : $intPart;

        $fracPart = rtrim($matches[2] ?? '', '0');

        // Borne : 14 chiffres max dans la partie entiere (parite
        // StoreMeterReadingRequest) — evite tout debordement d'entier PHP.
        if (strlen($intPart) > 14) {
            return null;
        }

        if (strlen($fracPart) > $scale) {
            // Trop de decimales pour la precision du compteur : refuser
            // plutot que d'arrondir silencieusement un releve.
            return null;
        }

        $factor = 10 ** $scale;

        $integer = (int) $intPart;

        if ($integer > intdiv(PHP_INT_MAX, $factor)) {
            return null;
        }

        $valueMinor = $integer * $factor + (int) str_pad($fracPart, $scale, '0');

        if ($valueMinor < 1 || $valueMinor > self::MAX_READING_VALUE_MINOR) {
            return null;
        }

        return $valueMinor;
    }
}
