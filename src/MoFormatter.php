<?php

declare(strict_types=1);

namespace EugeneErg\MoFormatterIcuI18nTranslator;

use EugeneErg\IcuI18nTranslator\DataTransferObjects\TranslationFile;
use EugeneErg\IcuI18nTranslator\FileLanguages;
use EugeneErg\IcuI18nTranslator\FormatterInterface;
use EugeneErg\MoFormatterIcuI18nTranslator\Mo\MoEntry;
use EugeneErg\MoFormatterIcuI18nTranslator\Mo\MoFile;
use EugeneErg\PoFormatterIcuI18nTranslator\Po\PoReader;
use EugeneErg\PoFormatterIcuI18nTranslator\Po\PoString;
use EugeneErg\PoFormatterIcuI18nTranslator\PoFormatter;

use function array_values;
use function implode;
use function preg_match;

/**
 * gettext MO files, the compiled catalogs gettext and WordPress load: what a PO file holds, without the
 * comments and the flags. The messages go through the PO formatter, so plural forms, contexts and printf
 * placeholders are read and written as there.
 *
 * A MO file cannot say which translations wait for a person: the machine ones (fuzzy in PO) are written
 * by default, so a site shows them; with $machine false only the checked ones are, as msgfmt does. Read
 * back, every translation is a person's — keep the PO file as the one that is edited.
 */
final readonly class MoFormatter implements FormatterInterface
{
    /**
     * A printf conversion, by which a text read from MO is taken as printf (MO keeps no php-format flag).
     */
    private const PRINTF = '/%(?:\\d+\\$)?[-+ 0#\']*\\d*(?:\\.\\d+)?(?:hh|h|ll|l|L|q|j|z|t)?[diouxXeEfFgGaAcsp]/';

    public function __construct(
        private PoFormatter $po = new PoFormatter(),
        private bool $machine = true,
        private PoReader $reader = new PoReader(),
    ) {
    }

    public function languages(): FileLanguages
    {
        return $this->po->languages();
    }

    /**
     * @throws MoException
     */
    public function parse(string $content, string $locale): TranslationFile
    {
        return $this->po->parse($this->toPo(MoFile::read($content)), $locale);
    }

    public function format(TranslationFile $file): string
    {
        $entries = [];

        foreach ($this->reader->read($this->po->format($file)) as $block) {
            $entry = $block->entry;

            if ($entry !== null && ($entry->isHeader() || $entry->isTranslated() || ($this->machine && $entry->isMachine()))) {
                $entries[] = new MoEntry($entry->msgctxt, $entry->msgid, $entry->msgidPlural, array_values($entry->msgstr));
            }
        }

        return MoFile::write($entries);
    }

    /**
     * @param list<MoEntry> $entries
     */
    private function toPo(array $entries): string
    {
        $blocks = [];

        foreach ($entries as $entry) {
            $lines = [];

            if (preg_match(self::PRINTF, implode("\0", [$entry->original, $entry->plural ?? '', ...$entry->translations])) === 1) {
                $lines[] = '#, php-format';
            }

            if ($entry->context !== null) {
                $lines[] = PoString::lines('msgctxt', $entry->context);
            }

            $lines[] = PoString::lines('msgid', $entry->original);

            if ($entry->plural === null) {
                $lines[] = PoString::lines('msgstr', $entry->translations[0] ?? '');
            } else {
                $lines[] = PoString::lines('msgid_plural', $entry->plural);

                foreach ($entry->translations as $index => $translation) {
                    $lines[] = PoString::lines("msgstr[{$index}]", $translation);
                }
            }

            $blocks[] = implode("\n", $lines);
        }

        return implode("\n\n", $blocks) . "\n";
    }
}
