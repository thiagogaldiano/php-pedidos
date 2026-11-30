# php-pedidos

Order intake API and persistence confirmation worker, built with PHP and Laravel.

The HTTP API publishes orders to `demo.pedidos.recebidos`. Run `php artisan pedidos:consume-confirmacoes` as a separate worker to consume `demo.pedidos.persistidos`.

The integration environment and Kafka, MySQL, and Redis configuration are documented in [kube-kafka-infra](https://github.com/thiagogaldiano/kube-kafka-infra).

## Run unit tests

Requirements: PHP 8.4, Composer 2, and the `rdkafka` extension.

```bash
composer install --no-interaction --prefer-dist
vendor/bin/phpunit tests
```

## CI/CD

Every push to `main` runs the unit tests. After they pass, the workflow builds and publishes `ghcr.io/thiagogaldiano/php-pedidos` with the `main` tag and a tag for the full commit SHA.
