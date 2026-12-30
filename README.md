# mo-formatter-icu-i18n-translator

gettext MO files for [eugene-erg/icu-i18n-translator](https://github.com/EugeneErg/icu-i18n-translator): the
compiled catalogs gettext, PHP's `gettext` extension and WordPress load. Plural forms, contexts and printf
placeholders are handled as in [PO files](https://github.com/EugeneErg/po-formatter-icu-i18n-translator), whose
formatter this one builds on.

```bash
composer require eugene-erg/mo-formatter-icu-i18n-translator
```

```php
use EugeneErg\MoFormatterIcuI18nTranslator\MoFormatter;
use EugeneErg\PoFormatterIcuI18nTranslator\PoFormatter;

$translator = new Translator(/* … */, formatters: ['po' => new PoFormatter(), 'mo' => new MoFormatter()]);

$translator->addFile('po', 'shop', file_get_contents('languages/shop.pot'), 'en');
file_put_contents('languages/shop-de_DE.po', $translator->getFile('po', 'shop', 'de_DE'));
file_put_contents('languages/shop-de_DE.mo', $translator->getFile('mo', 'shop', 'de_DE'));
```

## Keep the PO file as the one that is edited

A MO file is what a PO file holds without its comments and flags. It cannot say which translations wait for a
person (`fuzzy` in PO), so:

- **Written**, machine translations are included by default, so a site shows them at once; pass
  `new MoFormatter(machine: false)` to write only the checked ones, as `msgfmt` does.
- **Read**, every translation is taken as a person's.

So edit the PO file and make the MO file from it. With
[eugene-erg/sync-icu-i18n-translator](https://github.com/EugeneErg/sync-icu-i18n-translator) the MO file is a
derived file: written anew after its PO file, never read back.

```php
new FilePattern('languages/{domain}-{locale}.po', 'po', '{domain}', 'languages/{domain}.pot', [
    new DerivedFile('languages/{domain}-{locale}.mo', 'mo'),
]);
```

## The file

- Written little-endian, the messages sorted as gettext looks them up, without the optional hash table (gettext and
  WordPress do without it); read in either byte order.
- The header is the entry of the empty text: `Language`, `Plural-Forms` and `Content-Type` as the PO formatter writes
  them.
- A context is joined to its text by EOT (`\x04`), a plural text and the plural forms by NUL, as gettext does.
- MO keeps no `php-format` flag: a text read back is printf when it has a printf conversion (`%s`, `%1$d`…).

Not a MO file — too short, no magic number, a table or a string beyond its end — throws `MoException`
(`TranslatorExceptionInterface`).

## Testing

```bash
composer install
composer check      # pint --test, phpstan (level max, strict and deprecation rules), phpunit
```

## Supported versions

| Version | Since | Bug fixes | Security fixes |
|---|---|---|---|
| 1.x — LTS | 2026-12-03 | until 2.0 | until 2028-12-03 |

What the rows promise, and how to report a vulnerability: the [support policy](https://github.com/EugeneErg/.github/blob/main/SUPPORT.md) and the [security policy](https://github.com/EugeneErg/.github/blob/main/SECURITY.md).

What changed in each version: [releases](https://github.com/EugeneErg/mo-formatter-icu-i18n-translator/releases).

## License

MIT
