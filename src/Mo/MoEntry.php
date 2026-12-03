<?php

declare(strict_types=1);

namespace EugeneErg\MoFormatterIcuI18nTranslator\Mo;

/**
 * One message of a MO file: its context, its text and plural text, and the translation or its forms. The
 * header is the entry of the empty text.
 */
final readonly class MoEntry
{
    /**
     * @param list<string> $translations one, or a form for each plural form of the language
     */
    public function __construct(
        public string|null $context,
        public string $original,
        public string|null $plural,
        public array $translations,
    ) {
    }

    /**
     * What gettext looks the entry up by: the context and the text joined by EOT, the plural text after a NUL.
     */
    public function key(): string
    {
        return ($this->context === null ? '' : $this->context . "\x04") . $this->original . ($this->plural === null ? '' : "\0" . $this->plural);
    }
}
