# golden-market/sylius2-puckeditor

Plugin Sylius 2 : pages CMS hiérarchiques éditées avec [Puck](https://puckeditor.com/), rendues en Twig avec Bootstrap 5.

Usage interne (licence propriétaire). En préparation : voir [docs/PLAN.md](docs/PLAN.md).

## Développement

Base de test : MySQL 8.4, par exemple un conteneur jetable (mot de passe vide, à réserver au poste local) :

```bash
docker run --rm -d --name puckeditor-test-mysql -p 127.0.0.1:3399:3306 -e MYSQL_ALLOW_EMPTY_PASSWORD=yes mysql:8.4
```

Renseigner `DATABASE_URL` dans `tests/TestApplication/.env.local` et `.env.test.local` (non versionnés), puis :

```bash
composer install
(cd vendor/sylius/test-application && corepack yarn install && corepack yarn build)
vendor/bin/console assets:install

# tests fonctionnels : la base de test doit exister et être migrée
APP_ENV=test vendor/bin/console doctrine:database:create --if-not-exists
APP_ENV=test vendor/bin/console doctrine:migrations:migrate -n
vendor/bin/phpunit

vendor/bin/phpstan analyse
vendor/bin/ecs check
```

## Admin

Menu « Contenu » : **Pages** (`/admin/puck-pages`) et **Arbre des pages** (`/admin/puck-pages/tree`).
