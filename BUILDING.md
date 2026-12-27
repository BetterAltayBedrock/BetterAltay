# Building
## Pre-requisites
- A bash shell (git bash is sufficient for Windows)
- [`git`](https://git-scm.com) available in your shell
- The PHP 8.6 binary of BetterAltay, see below
- [`composer`](https://getcomposer.org) available in your shell

## PHP binary
BetterAltay needs PHP 8.6 with extensions that standard builds do not have, such as `parallel` (threads) and `nethernet` (player connections). [PHPBuild](https://github.com/BetterAltayBedrock/PHPBuild) has the [prebuilt binaries](https://github.com/BetterAltayBedrock/PHPBuild/releases) and the scripts to compile them.

Run Composer with that binary: replace `composer` in this guide with `path/to/your/php path/to/your/composer.phar`.

## Setting up environment
1. `git clone https://github.com/BetterAltayBedrock/BetterAltay.git`
2. `composer install`

## Checking out a different branch to build
1. `git checkout <branch to checkout>`
2. Re-run `composer install` to synchronize dependencies.

## Optimizing for release builds
1. Add the flags `--no-dev --classmap-authoritative` to your `composer install` command. This will reduce build size and improve autoloading speed.
2. Preprocess the source code by running `build/preprocessor/PreProcessor.php`. Usage instructions are provided in `build/preprocessor/README.md`.

### Note
Preprocessor requires that the `cpp` (c preprocessor) is available in your PATH.

## Building `BetterAltay.phar`
Run `composer make-server` using your preferred PHP binary. It'll drop a `BetterAltay.phar` into the current working directory.

You can also use the `--out` option to change the output filename.

## Running BetterAltay from source code
Run `src/pocketmine/PocketMine.php` using your preferred PHP binary.

## Running the tests
- Unit tests: `php vendor/bin/phpunit --bootstrap vendor/autoload.php tests/phpunit`
- Integration tests: `tests/run-server-tests.sh`. It builds the phar without the development packages, so run `composer install` again afterwards.
