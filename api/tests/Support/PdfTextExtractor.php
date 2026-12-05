<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * Extraction de texte depuis un PDF dompdf v3.
 *
 * dompdf compresse les flux de contenu (FlateDecode). Selon la police, le
 * texte est écrit soit en chaînes littérales `(...)`, soit en chaînes
 * hexadécimales `<...>` d'indices de glyphes — dans ce dernier cas la
 * correspondance glyphe → Unicode vit dans une table `ToUnicode`
 * (`beginbfchar` / `beginbfrange`) du PDF.
 *
 * L'ancienne version ne lisait que les chaînes littérales et décodait TOUS
 * les flux comme du texte : elle ramassait donc le CMap lui-même (36 octets
 * de contrôle) et ratait le contenu réel, d'où l'échec
 * « Identifiant employeur 12345678900012 absent du bulletin FR » (#10281).
 *
 * Mutualisé par PaySlipDzMentionsTest (F-09 / #1539),
 * PaySlipLegalMentionsByCountryTest (#9045) et PaySlipBilingualRenderTest.
 */
final class PdfTextExtractor
{
    public static function text(string $binary): string
    {
        $streams = self::streams($binary);

        // 1. Tables ToUnicode : code de glyphe → caractère Unicode.
        $map = [];
        foreach ($streams as $stream) {
            if (str_contains($stream, 'begincmap') || str_contains($stream, 'beginbfchar')) {
                $map += self::parseToUnicode($stream);
            }
        }

        // 2. Flux de contenu uniquement (les CMap et programmes de police ne
        //    sont pas du texte affiché).
        $text = '';
        foreach ($streams as $stream) {
            if (str_contains($stream, 'begincmap') || str_contains($stream, 'beginbfchar')) {
                continue;
            }
            if (! str_contains($stream, 'BT') && ! str_contains($stream, 'Tj') && ! str_contains($stream, 'TJ')) {
                continue;
            }
            $text .= self::extractStrings($stream, $map).' ';
        }

        // Normalisation des espaces Unicode (U+00A0, U+2000–U+200A, U+202F,
        // U+3000) et des doubles espaces (runs de texte scindés par dompdf).
        $text = (string) preg_replace('/[\x{00A0}\x{2000}-\x{200A}\x{202F}\x{3000}]/u', ' ', $text);
        $text = (string) preg_replace('/\s{2,}/', ' ', $text);

        return $text;
    }

    /**
     * @return list<string> flux décompressés
     */
    private static function streams(string $binary): array
    {
        $out = [];
        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $binary, $matches)) {
            foreach ($matches[1] as $stream) {
                $decoded = @gzuncompress($stream);
                if ($decoded === false) {
                    $decoded = @gzinflate($stream);
                }
                if ($decoded === false) {
                    continue;
                }
                $out[] = $decoded;
            }
        }

        return $out;
    }

    /**
     * @return array<string, string> code hexadécimal (majuscule) → UTF-8
     */
    private static function parseToUnicode(string $cmap): array
    {
        $map = [];

        // beginbfchar : <0001> <0041>
        if (preg_match_all('/beginbfchar(.*?)endbfchar/s', $cmap, $blocks)) {
            foreach ($blocks[1] as $block) {
                if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $block, $pairs, PREG_SET_ORDER)) {
                    foreach ($pairs as $pair) {
                        $map[strtoupper($pair[1])] = self::utf16HexToUtf8($pair[2]);
                    }
                }
            }
        }

        // beginbfrange : <0001> <0005> <0041>  ou  <0001> <0005> [<0041> <0042> ...]
        if (preg_match_all('/beginbfrange(.*?)endbfrange/s', $cmap, $blocks)) {
            foreach ($blocks[1] as $block) {
                if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*(?:<([0-9A-Fa-f]+)>|\[(.*?)\])/s', $block, $ranges, PREG_SET_ORDER)) {
                    foreach ($ranges as $range) {
                        $start = hexdec($range[1]);
                        $end = hexdec($range[2]);
                        $width = strlen($range[1]);

                        if (($range[3] ?? '') !== '') {
                            $base = hexdec($range[3]);
                            for ($code = $start; $code <= $end; $code++) {
                                $map[strtoupper(str_pad(dechex($code), $width, '0', STR_PAD_LEFT))]
                                    = self::utf16HexToUtf8(str_pad(dechex($base + ($code - $start)), strlen($range[3]), '0', STR_PAD_LEFT));
                            }
                        } elseif (($range[4] ?? '') !== '') {
                            if (preg_match_all('/<([0-9A-Fa-f]+)>/', $range[4], $items)) {
                                $code = $start;
                                foreach ($items[1] as $item) {
                                    $map[strtoupper(str_pad(dechex($code), $width, '0', STR_PAD_LEFT))]
                                        = self::utf16HexToUtf8($item);
                                    $code++;
                                }
                            }
                        }
                    }
                }
            }
        }

        return $map;
    }

    private static function utf16HexToUtf8(string $hex): string
    {
        if (strlen($hex) % 2 !== 0) {
            $hex = '0'.$hex;
        }
        $bytes = (string) hex2bin($hex);
        if ($bytes === '') {
            return '';
        }

        return (string) mb_convert_encoding($bytes, 'UTF-8', 'UTF-16BE');
    }

    /**
     * @param  array<string, string>  $map
     */
    private static function extractStrings(string $data, array $map): string
    {
        $text = '';
        $length = strlen($data);
        $i = 0;

        while ($i < $length) {
            $ch = $data[$i];

            if ($ch === '(') {
                // Chaîne littérale, avec échappements PDF.
                $buf = '';
                $i++;
                $depth = 1;
                while ($i < $length) {
                    $c = $data[$i];
                    if ($c === '\\' && ($i + 1) < $length) {
                        $buf .= $c.$data[$i + 1];
                        $i += 2;
                        continue;
                    }
                    if ($c === '(') {
                        $depth++;
                    } elseif ($c === ')') {
                        $depth--;
                        if ($depth === 0) {
                            $i++;
                            break;
                        }
                    }
                    $buf .= $c;
                    $i++;
                }
                $text .= self::decodeRun($buf, $map).' ';
                continue;
            }

            if ($ch === '<' && ($i + 1) < $length && $data[$i + 1] !== '<') {
                // Chaîne hexadécimale : indices de glyphes.
                $end = strpos($data, '>', $i);
                if ($end === false) {
                    break;
                }
                $hex = (string) preg_replace('/\s+/', '', substr($data, $i + 1, $end - $i - 1));
                $text .= self::decodeHex($hex, $map).' ';
                $i = $end + 1;
                continue;
            }

            $i++;
        }

        return $text;
    }

    /**
     * @param  array<string, string>  $map
     */
    private static function decodeHex(string $hex, array $map): string
    {
        if ($hex === '') {
            return '';
        }
        if (strlen($hex) % 2 !== 0) {
            $hex = '0'.$hex;
        }

        // Largeur de code : celle des clés du CMap (2 octets en pratique).
        $width = 4;
        if ($map !== []) {
            $width = max(array_map('strlen', array_keys($map)));
        }

        $out = '';
        foreach (str_split($hex, $width) as $code) {
            $key = strtoupper($code);
            if (isset($map[$key])) {
                $out .= $map[$key];
                continue;
            }
            // Pas de CMap : le flux est déjà de l'UTF-16BE.
            $out .= self::utf16HexToUtf8($code);
        }

        return $out;
    }

    /**
     * @param  array<string, string>  $map
     */
    private static function decodeRun(string $run, array $map): string
    {
        $decoded = preg_replace_callback(
            '/\\\\([0-7]{3})/',
            static fn (array $m): string => chr((int) octdec($m[1])),
            $run
        );
        $decoded = (string) preg_replace('/\\\\([()\\\\])/', '$1', (string) $decoded);

        if (! str_contains($decoded, "\0")) {
            return $decoded;
        }

        // Endianness : BOM explicite, sinon position du premier octet nul.
        if (str_starts_with($decoded, "\xFE\xFF")) {
            return (string) mb_convert_encoding(substr($decoded, 2), 'UTF-8', 'UTF-16BE');
        }
        if (str_starts_with($decoded, "\xFF\xFE")) {
            return (string) mb_convert_encoding(substr($decoded, 2), 'UTF-8', 'UTF-16LE');
        }

        $littleEndian = isset($decoded[1]) && $decoded[1] === "\0";

        return (string) mb_convert_encoding($decoded, 'UTF-8', $littleEndian ? 'UTF-16LE' : 'UTF-16BE');
    }
}
