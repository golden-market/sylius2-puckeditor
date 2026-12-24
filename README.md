# golden-market/sylius2-puckeditor

Plugin Sylius 2 : pages CMS hiérarchiques éditées avec [Puck](https://puckeditor.com/), rendues en Twig avec Bootstrap 5.

Usage interne (licence propriétaire). En préparation : voir [docs/PLAN.md](docs/PLAN.md).

## Développement

```bash
composer install
# base de test : renseigner DATABASE_URL dans tests/TestApplication/.env.local (non versionné)
vendor/bin/console lint:container
vendor/bin/console doctrine:database:create --if-not-exists
vendor/bin/console doctrine:migrations:migrate -n
vendor/bin/phpstan analyse
vendor/bin/ecs check
```

L'écran de la boutique et de l'admin de l'application de test demandent aussi la compilation des assets (`composer frontend-clear`, avec `yarn`). Pas encore fait.
