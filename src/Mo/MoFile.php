<?php

declare(strict_types=1);

namespace EugeneErg\MoFormatterIcuI18nTranslator\Mo;

use EugeneErg\MoFormatterIcuI18nTranslator\MoException;

use function array_map;
use function count;
use function explode;
use function implode;
use function is_int;
use function pack;
use function str_contains;
use function strcmp;
use function strlen;
use function substr;
use function unpack;
use function usort;

/**
 * The binary layout of a MO file: a header, a table of the original strings and one of the translations
 * (length and offset each), the strings after them. Written little-endian, sorted by key as gettext looks
 * them up, without the optional hash table; read in either byte order.
 *
 * @see https://www.gnu.org/software/gettext/manual/html_node/MO-Files.html
 */
final class MoFile
{
    private const MAGIC = 0x950412DE;

    private const HEADER_SIZE = 28;

    /**
     * @return list<MoEntry>
     *
     * @throws MoException
     */
    public static function read(string $content): array
    {
        if (strlen($content) < self::HEADER_SIZE) {
            throw new MoException('Not a MO file: shorter than its header.');
        }

        $format = match (self::uint($content, 0, 'V')) {
            self::MAGIC => 'V',
            0xDE120495 => 'N',
            default => throw new MoException('Not a MO file: no magic number.'),
        };
        $count = self::uint($content, 8, $format);
        $originals = self::uint($content, 12, $format);
        $translations = self::uint($content, 16, $format);
        $entries = [];

        for ($index = 0; $index < $count; ++$index) {
            $original = self::string($content, $originals + $index * 8, $format);
            $translation = self::string($content, $translations + $index * 8, $format);
            $entries[] = self::entry($original, $translation);
        }

        return $entries;
    }

    /**
     * @param list<MoEntry> $entries
     */
    public static function write(array $entries): string
    {
        usort($entries, static fn (MoEntry $a, MoEntry $b): int => strcmp($a->key(), $b->key()));
        $count = count($entries);
        $originalsAt = self::HEADER_SIZE;
        $translationsAt = $originalsAt + $count * 8;
        $offset = $translationsAt + $count * 8;
        $originals = '';
        $translations = '';
        $strings = '';

        foreach ([array_map(static fn (MoEntry $entry): string => $entry->key(), $entries), array_map(static fn (MoEntry $entry): string => implode("\0", $entry->translations), $entries)] as $table => $values) {
            foreach ($values as $value) {
                $pair = pack('VV', strlen($value), $offset);
                $table === 0 ? $originals .= $pair : $translations .= $pair;
                $strings .= $value . "\0";
                $offset += strlen($value) + 1;
            }
        }

        return pack('VVVVVVV', self::MAGIC, 0, $count, $originalsAt, $translationsAt, 0, $offset) . $originals . $translations . $strings;
    }

    private static function entry(string $original, string $translation): MoEntry
    {
        $context = null;

        if (str_contains($original, "\x04")) {
            [$context, $original] = explode("\x04", $original, 2);
        }

        $plural = null;

        if (str_contains($original, "\0")) {
            [$original, $plural] = explode("\0", $original, 2);
        }

        return new MoEntry($context, $original, $plural, explode("\0", $translation));
    }

    /**
     * @throws MoException
     */
    private static function uint(string $content, int $offset, string $format): int
    {
        $value = strlen($content) >= $offset + 4 ? unpack($format, $content, $offset) : false;
        $number = $value === false ? null : $value[1] ?? null;

        return is_int($number) ? $number : throw new MoException('Not a MO file: it ends inside a table.');
    }

    /**
     * @throws MoException
     */
    private static function string(string $content, int $at, string $format): string
    {
        $length = self::uint($content, $at, $format);
        $offset = self::uint($content, $at + 4, $format);

        if ($offset + $length > strlen($content)) {
            throw new MoException('Not a MO file: a string beyond its end.');
        }

        return substr($content, $offset, $length);
    }
}
