#!/usr/bin/env bash
# Runs the PHP tests in Docker on each supported Symfony version, or on the one given.
set -euo pipefail
cd "$(dirname "$0")"
for symfony in ${1:-5.4 6.4 7.4}; do
    echo "== Symfony $symfony"
    # framework-bundle alone lets Composer pick newer versions of the other components.
    # Old Symfony releases have advisories that Composer would otherwise refuse to install.
    docker run --rm -e COMPOSER_NO_SECURITY_BLOCKING=1 -e COMPOSER_ROOT_VERSION=dev-main -v "$PWD:/src:ro" composer:2 sh -c "
        mkdir /tmp/pkg && cd /tmp/pkg && cp -r /src/composer.json /src/phpunit.xml.dist /src/src /src/tests /src/bin . &&
        composer require --dev --quiet --no-interaction \
            symfony/framework-bundle:$symfony.* symfony/http-kernel:$symfony.* symfony/http-foundation:$symfony.* \
            symfony/dependency-injection:$symfony.* symfony/event-dispatcher:$symfony.* symfony/routing:$symfony.* &&
        composer show 'symfony/*' | grep -E 'http-kernel|framework' | cut -c1-60 &&
        vendor/bin/phpunit --colors=never --display-deprecations --fail-on-deprecation --fail-on-risky"
done
