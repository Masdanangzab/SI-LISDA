# Kandidat lingkungan uji, bukan image produksi.
FROM composer:2 AS composer_bin
FROM php:8.4-cli-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends git unzip libcurl4-openssl-dev libxml2-dev libonig-dev libzip-dev libpng-dev libjpeg62-turbo-dev libsqlite3-dev && docker-php-ext-configure gd --with-jpeg && docker-php-ext-install -j2 curl dom mbstring pdo_mysql pdo_sqlite xml xmlwriter xmlreader simplexml zip gd && rm -rf /var/lib/apt/lists/*
COPY --from=composer_bin /usr/bin/composer /usr/local/bin/composer
RUN useradd -m -u 10001 tester && mkdir /work && chown tester:tester /work
WORKDIR /work
COPY --chown=tester:tester install.php ./install.php
COPY --chown=tester:tester overlay ./overlay
USER tester
RUN php install.php silisda-test
RUN cd silisda-test && composer audit --locked --no-interaction
WORKDIR /work/silisda-test
ENV SILISDA_DISPOSABLE_TEST=YES SILISDA_OFFLINE_TEST=YES
CMD ["bash", "ops/staging-tests.sh"]
