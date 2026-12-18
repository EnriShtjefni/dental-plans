<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Keeps SMS text inside the standard GSM-7 alphabet.
 *
 * One character outside it (e.g. Albanian "ë" or "ç") switches the whole SMS to
 * Unicode: 70 instead of 160 characters per SMS, so it costs about twice as
 * much. Such characters are replaced with their plain letter ("ë" → "e").
 * Letters that GSM-7 already has (è é à ù ò ì ä ö ü ñ Ç …) are kept.
 */
final class GsmText
{
    private const string ALPHABET = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !\"#¤%&'()*+,-./0123456789:;<=>?¡"
        .'ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà'
        .'^{}\\[~]|€';

    /**
     * How long the SMS is and how many SMS it is billed as.
     * GSM-7: 160 characters in one SMS, 153 per part when longer
     * (^{}\\[~]|€ count twice). Unicode: 70, then 67 per part.
     *
     * @return array{characters: int, sms: int, unicode: bool}
     */
    public static function measure(string $text): array
    {
        $unicode = false;
        $length = 0;

        foreach (mb_str_split($text) as $char) {
            if (! str_contains(self::ALPHABET, $char)) {
                $unicode = true;
            }

            $length += str_contains('^{}\\[~]|€', $char) ? 2 : 1;
        }

        if ($unicode) {
            $length = mb_strlen($text);
            $sms = $length <= 70 ? 1 : (int) ceil($length / 67);
        } else {
            $sms = $length <= 160 ? 1 : (int) ceil($length / 153);
        }

        return ['characters' => $length, 'sms' => max(1, $sms), 'unicode' => $unicode];
    }

    public static function toGsm7(string $text): string
    {
        $result = '';

        foreach (mb_str_split($text) as $char) {
            if (str_contains(self::ALPHABET, $char)) {
                $result .= $char;

                continue;
            }

            $plain = match ($char) {
                '’', '‘' => "'",
                '“', '”', '„' => '"',
                '–', '—' => '-',
                '…' => '...',
                default => Str::ascii($char),
            };

            $result .= $plain !== '' ? $plain : '?';
        }

        return $result;
    }
}
