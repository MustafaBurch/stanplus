# Image for the hosting platform (Railway): PHP serves the frontend, the API and Swagger,
# with the same router (backend/server.php) as in local development.
FROM php:8.2-cli

# pdo_mysql: database driver; unzip: Composer needs it to unpack libraries
RUN apt-get update && apt-get install -y unzip && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Libraries first: Docker reuses this step while composer.lock doesn't change
COPY backend/composer.json backend/composer.lock backend/
RUN cd backend && composer install --no-dev --no-interaction

COPY . .

# The template reads every value from environment variables, so no secret is in the image
RUN cp backend/config/config.example.php backend/config/config.php

# php -S answers one request at a time by default; 4 workers answer 4 at once
ENV PHP_CLI_SERVER_WORKERS=4

# 1. stop if JWT_SECRET is missing (the template's default value is public)
# 2. create the tables, only if the database is still empty
# 3. start the server on the port that the platform chooses
CMD : "${JWT_SECRET:?JWT_SECRET is not set}" \
    && php database/import.php \
    && exec php -S 0.0.0.0:${PORT:-8000} backend/server.php
