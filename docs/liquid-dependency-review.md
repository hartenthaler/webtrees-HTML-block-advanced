# Liquid PHP dependency review

> Reviewed 2026-08-14. This is a decision record, not an installation instruction.

## Candidate

The candidate parser is [`liquid/liquid`](https://packagist.org/packages/liquid/liquid), maintained at [kalimatas/php-liquid](https://github.com/kalimatas/php-liquid). The reviewed current version is `1.4.45`.

## Size and dependencies

| Item | Current value |
| --- | --- |
| Production PHP source | 123,313 bytes (about 120 KiB) |
| Complete repository snapshot | 313,116 bytes (about 306 KiB) |
| Runtime Composer dependencies | none besides PHP |
| PHP requirement | `^8.2` |
| webtrees 2.2.6 PHP requirement | `8.3 - 8.6` |

The development tools listed by the package are not runtime dependencies and must not be shipped with the module.

## License

The package is licensed under the permissive MIT License. It allows use, modification, distribution, sublicensing, and sale. The copyright and permission notice must be retained in copies or substantial portions of the package.

An MIT dependency can be distributed with this GPL-3.0-or-later module. The module release must retain the dependency's license and copyright notice; the module itself remains GPL-3.0-or-later.

## Recommended packaging

Do not require a webtrees installation to run Composer and do not rely on an undeclared copy in webtrees core.

Instead, a future module release should:

1. add a module-local `composer.json` locking the reviewed compatible dependency version;
2. build a production-only module-local `vendor/` directory for the release archive;
3. load only that module-local autoloader;
4. include the upstream MIT license and copyright notice in the release archive;
5. document the package version in the change log and review updates before upgrading.

Before adoption, the technical spike must verify the parser's escaping configuration, feature disablement, and behavior with the supported webtrees versions.
