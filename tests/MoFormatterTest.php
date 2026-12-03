<?php

declare(strict_types=1);

namespace Tests;

use EugeneErg\IcuI18nTranslator\Testing\InMemoryTranslator;
use EugeneErg\IcuI18nTranslator\Translator;
use EugeneErg\MoFormatterIcuI18nTranslator\Mo\MoEntry;
use EugeneErg\MoFormatterIcuI18nTranslator\Mo\MoFile;
use EugeneErg\MoFormatterIcuI18nTranslator\MoException;
use EugeneErg\MoFormatterIcuI18nTranslator\MoFormatter;
use EugeneErg\PoFormatterIcuI18nTranslator\PoFormatter;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function pack;
use function strlen;
use function substr;

/**
 * @internal
 */
final class MoFormatterTest extends TestCase
{
    private const POT = <<<'EOD'
        msgid ""
        msgstr ""
        "Content-Type: text/plain; charset=UTF-8\n"

        msgid "Hello"
        msgstr ""

        #, php-format
        msgid "Hello, %s!"
        msgstr ""

        msgctxt "verb"
        msgid "Post"
        msgstr ""

        #, php-format
        msgid "%d item"
        msgid_plural "%d items"
        msgstr[0] ""
        msgstr[1] ""

        EOD;

    /**
     * @param list<MoEntry> $entries
     *
     * @return array<string, MoEntry>
     */
    private static function byKey(array $entries): array
    {
        $result = [];

        foreach ($entries as $entry) {
            $result[$entry->key()] = $entry;
        }

        return $result;
    }

    #[Test]
    public function aMoFileIsWrittenFromWhatThePoFileHolds(): void
    {
        $translator = $this->translator(new MoFormatter());

        $mo = $translator->getFile('mo', 'shop', 'ru');
        $entries = self::byKey(MoFile::read($mo));

        $this->assertSame(['', "%d item\0%d items", 'Hello', 'Hello, %s!', "verb\x04Post"], array_keys($entries), 'sorted as gettext looks them up');
        $this->assertStringContainsString('Plural-Forms: nplurals=3;', $entries['']->translations[0]);
        $this->assertSame(['Привет'], $entries['Hello']->translations);
        $this->assertSame(['Привет, %s!'], $entries['Hello, %s!']->translations);
        $this->assertSame(['Опубликовать'], $entries["verb\x04Post"]->translations);
        $this->assertSame(['%d товар', '%d товаров', '%d товаров'], $entries["%d item\0%d items"]->translations);
        $this->assertSame('verb', $entries["verb\x04Post"]->context);
    }

    #[Test]
    public function machineTranslationsCanBeLeftOut(): void
    {
        $entries = self::byKey(MoFile::read($this->translator(new MoFormatter(machine: false))->getFile('mo', 'shop', 'ru')));

        $this->assertSame([''], array_keys($entries), 'only the header: every text here is a provider\'s');
    }

    #[Test]
    public function aMoFileIsReadBackAsItsTranslations(): void
    {
        $translator = $this->translator(new MoFormatter());
        $mo = $translator->getFile('mo', 'shop', 'ru');

        $file = (new MoFormatter())->parse($mo, 'ru');

        $this->assertSame(['en', 'ru'], array_keys($file->trees));
        $other = $this->translator(new MoFormatter(), []);
        $other->importTranslations('mo', 'shop', $mo, 'ru');
        $this->assertSame($mo, $other->getFile('mo', 'shop', 'ru'));
        $this->assertSame((new PoFormatter())->languages(), (new MoFormatter())->languages());
    }

    #[Test]
    public function bothByteOrdersAreRead(): void
    {
        $little = MoFile::write([new MoEntry(null, 'a', null, ['b'])]);
        $big = '';

        for ($at = 0; $at < 28 + 16; $at += 4) {
            $big .= pack('N', unpack('V', $little, $at)[1] ?? 0);
        }

        $big .= substr($little, 28 + 16);

        $this->assertEquals(MoFile::read($little), MoFile::read($big));
        $this->assertSame(['b'], MoFile::read($big)[0]->translations);
    }

    #[Test]
    public function anotherFileIsRefused(): void
    {
        foreach (['short' => 'Not a MO file: shorter than its header.', str_repeat('x', 28) => 'Not a MO file: no magic number.'] as $content => $message) {
            try {
                MoFile::read($content);
                self::fail('No exception.');
            } catch (MoException $exception) {
                $this->assertSame($message, $exception->getMessage());
            }
        }

        $valid = MoFile::write([new MoEntry(null, 'a', null, ['b'])]);

        try {
            MoFile::read(substr($valid, 0, strlen($valid) - 3));
            self::fail('No exception.');
        } catch (MoException $exception) {
            $this->assertSame('Not a MO file: a string beyond its end.', $exception->getMessage());
        }

        $this->expectExceptionObject(new MoException('Not a MO file: it ends inside a table.'));
        MoFile::read(pack('VVVVVVV', 0x950412DE, 0, 1, 100, 108, 0, 0));
    }

    /**
     * @param array<string, string>|null $dictionary
     */
    private function translator(MoFormatter $mo, array|null $dictionary = null): Translator
    {
        $memory = new InMemoryTranslator(['po' => new PoFormatter(), 'mo' => $mo], $dictionary ?? ['Hello' => 'Привет', 'Post' => 'Опубликовать', 'item' => 'товар', 'items' => 'товаров']);
        $memory->translator->addFile('po', 'shop', self::POT, 'en');

        return $memory->translator;
    }
}
