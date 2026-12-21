<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * Extraction de texte depuis un PDF dompdf v3.
 *
 * dompdf compresse les flux de contenu (FlateDecode). Selon la police, le
 * texte est ecrit soit en chaine litterale `(...)` (polices coeur PDF), soit
 * en chaine hexadecimale `<...>` (polices TrueType embarquees, encodees en
 * Identity-H). Dans ce second cas les codes ne sont PAS des points de code
 * Unicode mais des identifiants de glyphe : il faut la table `/ToUnicode`
 * du PDF pour les traduire. Cette classe decompresse chaque stream, lit les
 * CMap `beginbfchar`/`beginbfrange`, puis reconstruit le texte affiche — ce
 * qui permet d'assertir sur le contenu reel du bulletin plutot que sur les
 * octets bruts du binaire.
 *
 * Mutualise par PaySlipDzMentionsTest (F-09 / #1539) et
 * PaySlipLegalMentionsByCountryTest (#9045).
 */
final class PdfTextExtractor
{
    /**
     * Marqueur d'un CMap identite (`<lo> <hi> <lo>` : code = point de code).
     * Dompdf emet `<0000> <FFFF> <0000>` pour les polices Identity-H : le
     * developper en 65 536 entrees par police consomme plus de 128 Mo de
     * memoire (limite PHP par defaut) pendant le test pays.
     */
    private const IDENTITY_MARKER = '__identity__';

    public static function text(string $binary): string
    {
        $streams = self::decompressedStreams($binary);
        $cmap = self::buildCMap($streams);

        $text = '';
        foreach ($streams as $stream) {
            // Les fontes et les CMap embarquées ne sont pas des pages.
            if (preg_match('/\bBT\b/', $stream) !== 1 || preg_match('/\bET\b/', $stream) !== 1) {
                continue;
            }

            $text .= self::extractText($stream, $cmap).' ';
        }

        return $text;
    }

    /**
     * Decompresse tous les streams FlateDecode du PDF (les streams non
     * compresses sont rendus tels quels).
     *
     * @return list<string>
     */
    private static function decompressedStreams(string $binary): array
    {
        $streams = [];

        // La longueur declaree dans le dictionnaire (`/Length N`) est la seule
        // source fiable pour delimiter un flux. Une regex sur `\r?\nendstream`
        // peut avaler un octet 0x0D qui appartient aux donnees compressees : le
        // flux devient tronque, `gzuncompress` echoue et le texte de la page
        // est perdu (echec aleatoire quand le checksum zlib finit par 0x0D).
        if (preg_match_all('/<<(?:(?!<<|>>).)*\/Length\s+(\d+)(?:(?!<<|>>).)*>>\s*stream\r?\n/s', $binary, $matches, PREG_OFFSET_CAPTURE) > 0) {
            foreach ($matches[1] as $index => $lengthMatch) {
                $length = (int) $lengthMatch[0];
                $dataStart = $matches[0][$index][1] + strlen($matches[0][$index][0]);
                $stream = substr($binary, $dataStart, $length);
                $decoded = @gzuncompress($stream);
                $streams[] = $decoded === false ? $stream : $decoded;
            }

            return $streams;
        }

        // Repli (PDF sans `/Length` direct) : un CR juste avant LF peut etre le
        // dernier octet de la somme Adler-32. Ne jamais le retirer avant la
        // decompression ; ne le retirer qu'en cas de vrai separateur CRLF.
        if (! preg_match_all('/\bstream\r?\n(.*?)\nendstream/s', $binary, $matches)) {
            return $streams;
        }

        foreach ($matches[1] as $stream) {
            $decoded = @gzuncompress($stream);
            if ($decoded === false && str_ends_with($stream, "\r")) {
                // Cas d'un vrai séparateur CRLF après le flux.
                $stream = substr($stream, 0, -1);
                $decoded = @gzuncompress($stream);
            }
            $streams[] = $decoded === false ? $stream : $decoded;
        }

        return $streams;
    }

    /**
     * Construit la table code -> UTF-8 a partir des CMap `/ToUnicode`.
     *
     * @param  list<string>  $streams
     * @return array<string, string>
     */
    private static function buildCMap(array $streams): array
    {
        $map = [];

        foreach ($streams as $stream) {
            if (str_contains($stream, 'beginbfchar') === false && str_contains($stream, 'beginbfrange') === false) {
                continue;
            }

            if (preg_match_all('/beginbfchar(.*?)endbfchar/s', $stream, $blocks)) {
                foreach ($blocks[1] as $block) {
                    if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $block, $pairs, PREG_SET_ORDER)) {
                        foreach ($pairs as $pair) {
                            $map[strtoupper($pair[1])] = self::utf16beToUtf8($pair[2]);
                        }
                    }
                }
            }

            if (preg_match_all('/beginbfrange(.*?)endbfrange/s', $stream, $blocks)) {
                foreach ($blocks[1] as $block) {
                    // Forme tableau : <lo> <hi> [<d1> <d2> ...]
                    if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*\[(.*?)\]/s', $block, $ranges, PREG_SET_ORDER)) {
                        foreach ($ranges as $range) {
                            $lo = (int) hexdec($range[1]);
                            $width = strlen($range[1]);
                            preg_match_all('/<([0-9A-Fa-f]+)>/', $range[3], $dsts);
                            foreach ($dsts[1] as $offset => $dst) {
                                $code = strtoupper(str_pad(dechex($lo + $offset), $width, '0', STR_PAD_LEFT));
                                $map[$code] = self::utf16beToUtf8($dst);
                            }
                        }
                    }

                    // Forme simple : <lo> <hi> <dst>
                    if (preg_match_all('/<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>\s*<([0-9A-Fa-f]+)>/', $block, $ranges, PREG_SET_ORDER)) {
                        foreach ($ranges as $range) {
                            $lo = (int) hexdec($range[1]);
                            $hi = (int) hexdec($range[2]);
                            $width = strlen($range[1]);
                            $dst = (int) hexdec($range[3]);
                            $dstWidth = strlen($range[3]);
                            // Identite (code -> meme code) : inutile de materialiser
                            // la plage, decodeHexRun decode ces codes en UTF-16BE.
                            if ($lo === $dst && $width === $dstWidth) {
                                $map[self::IDENTITY_MARKER] = (string) $width;

                                continue;
                            }
                            for ($code = $lo; $code <= $hi; $code++) {
                                $key = strtoupper(str_pad(dechex($code), $width, '0', STR_PAD_LEFT));
                                $value = str_pad(dechex($dst + ($code - $lo)), $dstWidth, '0', STR_PAD_LEFT);
                                $map[$key] = self::utf16beToUtf8($value);
                            }
                        }
                    }
                }
            }
        }

        return $map;
    }

    /**
     * Parcourt un flux de contenu et rend les chaines litterales `(...)` et
     * hexadecimales `<...>` qu'il contient.
     *
     * @param  array<string, string>  $cmap
     */
    private static function extractText(string $data, array $cmap): string
    {
        $text = '';
        $length = strlen($data);
        $i = 0;

        while ($i < $length) {
            $ch = $data[$i];

            if ($ch === '(') {
                [$run, $i] = self::readLiteralString($data, $i);
                $text .= self::decodeRun($run).' ';

                continue;
            }

            if ($ch === '<') {
                // `<<` ouvre un dictionnaire : ce n'est pas une chaine de texte.
                if (($i + 1) < $length && $data[$i + 1] === '<') {
                    $i += 2;

                    continue;
                }

                [$hex, $i] = self::readHexString($data, $i);
                $text .= self::decodeHexRun($hex, $cmap).' ';

                continue;
            }

            $i++;
        }

        // Un octet non UTF-8 dans un flux binaire annulerait tout le
        // remplacement /u, y compris les montants valides de la page.
        $text = mb_scrub($text, 'UTF-8');

        // Normalisation des espaces Unicode (U+00A0, U+2000-U+200A, U+202F,
        // U+3000) et des doubles espaces (runs de texte scindes par dompdf).
        $text = (string) preg_replace('/[\x{00A0}\x{2000}-\x{200A}\x{202F}\x{3000}]/u', ' ', $text);
        $text = preg_replace('/\s{2,}/', ' ', $text);

        return (string) $text;
    }

    /**
     * Lit une chaine litterale PDF a partir de la parenthese ouvrante.
     *
     * Le backslash est conserve dans le buffer pour que decodeRun() le resolve
     * — sinon un `\)` fermerait la chaine trop tot et desynchroniserait tout le
     * flux (regression observee sur les libelles canadiens
     * « Business Number (BN) »).
     *
     * @return array{0: string, 1: int} le contenu brut et l'index suivant la parenthese fermante
     */
    private static function readLiteralString(string $data, int $start): array
    {
        $length = strlen($data);
        $buf = '';
        $i = $start + 1;

        while ($i < $length) {
            $ch = $data[$i];
            if ($ch === '\\' && ($i + 1) < $length) {
                $buf .= $ch.$data[$i + 1];
                $i += 2;

                continue;
            }

            if ($ch === ')') {
                return [$buf, $i + 1];
            }
            $buf .= $ch;
            $i++;
        }

        return [$buf, $length];
    }

    /**
     * Lit une chaine hexadecimale PDF a partir du chevron ouvrant.
     *
     * @return array{0: string, 1: int} les chiffres hexadecimaux et l'index suivant le chevron fermant
     */
    private static function readHexString(string $data, int $start): array
    {
        $length = strlen($data);
        $hex = '';
        $i = $start + 1;

        while ($i < $length) {
            $ch = $data[$i];
            if ($ch === '>') {
                return [$hex, $i + 1];
            }
            if (ctype_xdigit($ch)) {
                $hex .= $ch;
            }
            $i++;
        }

        return [$hex, $length];
    }

    /**
     * Decode une chaine hexadecimale de texte via la CMap `/ToUnicode`.
     *
     * @param  array<string, string>  $cmap
     */
    private static function decodeHexRun(string $hex, array $cmap): string
    {
        $hex = strtoupper((string) preg_replace('/\s+/', '', $hex));
        if ($hex === '') {
            return '';
        }

        if ($cmap !== []) {
            $identity = isset($cmap[self::IDENTITY_MARKER]);
            $width = $identity ? (int) $cmap[self::IDENTITY_MARKER] : 0;
            foreach ($cmap as $key => $_value) {
                if ($key !== self::IDENTITY_MARKER) {
                    $width = strlen((string) $key);

                    break;
                }
            }
            if ($width > 0 && (strlen($hex) % $width) === 0) {
                $out = '';
                $complete = true;
                for ($i = 0, $len = strlen($hex); $i < $len; $i += $width) {
                    $code = substr($hex, $i, $width);
                    if ($code !== self::IDENTITY_MARKER && isset($cmap[$code])) {
                        $out .= $cmap[$code];

                        continue;
                    }
                    if ($identity) {
                        $out .= self::utf16beToUtf8($code);

                        continue;
                    }
                    $complete = false;

                    break;
                }
                if ($complete) {
                    return $out;
                }
            }
        }

        // Repli : chaine UTF-16BE (ou ASCII simple) sans CMap exploitable.
        if ((strlen($hex) % 2) === 1) {
            $hex .= '0';
        }
        $bytes = hex2bin($hex);
        if ($bytes === false || $bytes === '') {
            return '';
        }
        if (str_starts_with($bytes, "\xFE\xFF")) {
            return mb_convert_encoding(substr($bytes, 2), 'UTF-8', 'UTF-16BE');
        }
        if (str_starts_with($bytes, "\xFF\xFE")) {
            return mb_convert_encoding(substr($bytes, 2), 'UTF-8', 'UTF-16LE');
        }
        if (str_contains($bytes, "\0")) {
            return mb_convert_encoding($bytes, 'UTF-8', 'UTF-16BE');
        }

        return $bytes;
    }

    private static function utf16beToUtf8(string $hex): string
    {
        if ((strlen($hex) % 2) === 1) {
            $hex .= '0';
        }
        $bytes = hex2bin($hex);
        if ($bytes === false || $bytes === '') {
            return '';
        }

        return mb_convert_encoding($bytes, 'UTF-8', 'UTF-16BE');
    }

    private static function decodeRun(string $run): string
    {
        $decoded = preg_replace_callback(
            '/\\\\([0-7]{3})/',
            static fn (array $m): string => chr((int) octdec($m[1])),
            $run
        );
        $decoded = preg_replace('/\\\\([()\\\\])/', '$1', (string) $decoded);

        if (str_contains((string) $decoded, "\0") === false) {
            return (string) $decoded;
        }

        // Endianness : BOM explicite, sinon position du premier octet nul.
        if (str_starts_with((string) $decoded, "\xFE\xFF")) {
            return mb_convert_encoding(substr((string) $decoded, 2), 'UTF-8', 'UTF-16BE');
        }
        if (str_starts_with((string) $decoded, "\xFF\xFE")) {
            return mb_convert_encoding(substr((string) $decoded, 2), 'UTF-8', 'UTF-16LE');
        }

        $littleEndian = isset($decoded[1]) && $decoded[1] === "\0";

        return mb_convert_encoding((string) $decoded, 'UTF-8', $littleEndian ? 'UTF-16LE' : 'UTF-16BE');
    }
}
