<?php

declare(strict_types=1);

namespace EugeneErg\MoFormatterIcuI18nTranslator;

use EugeneErg\IcuI18nTranslator\Exceptions\TranslatorExceptionInterface;
use InvalidArgumentException;

/**
 * Content that is not a gettext MO file.
 */
final class MoException extends InvalidArgumentException implements TranslatorExceptionInterface
{
}
