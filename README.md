# golden-market/sylius2-puckeditor

Plugin Sylius 2 : pages CMS hiérarchiques éditées avec [Puck](https://puckeditor.com/), rendues en Twig avec Bootstrap 5.

Usage interne (licence propriétaire).

- [Installation et configuration](docs/INSTALLATION.md)
- [Guide de l'éditeur et des blocs](docs/BLOCS.md)
- [Plan et avancement](docs/PLAN.md)

## Développement

Base de test : MySQL 8.4, par exemple un conteneur jetable (mot de passe vide, à réserver au poste local) :

```bash
docker run --rm -d --name puckeditor-test-mysql -p 127.0.0.1:3399:3306 -e MYSQL_ALLOW_EMPTY_PASSWORD=yes mysql:8.4
```

Renseigner `DATABASE_URL` dans `tests/TestApplication/.env.local` et `.env.test.local` (non versionnés), puis :

```bash
composer install
(cd vendor/sylius/test-application && corepack yarn install && corepack yarn build)
vendor/bin/console assets:install vendor/sylius/test-application/public

# tests fonctionnels : la base de test doit exister et être migrée
APP_ENV=test vendor/bin/console doctrine:database:create --if-not-exists
APP_ENV=test vendor/bin/console doctrine:migrations:migrate -n
vendor/bin/phpunit

vendor/bin/phpstan analyse
vendor/bin/ecs check
```

### Éditeur (React)

Les fichiers construits de `public/editor` sont versionnés : **reconstruire et les commiter après toute modification** de `assets/editor`.

```bash
cd assets/editor
npm install
npm run build
npm test                 # même HTML que la référence, et reprise du texte riche
npm run parity:update    # après un changement voulu de rendu, puis relancer phpunit
```

Les blocs fixes ont deux rendus qui doivent rester identiques : `assets/editor/src/blocks` (éditeur) et `templates/shop/block` (boutique). Les blocs qui lisent le catalogue n'ont qu'un rendu Twig : l'éditeur le demande au serveur.

## Traductions

Les libellés propres à Puck sont dans `assets/editor/src/puckFr.js`, les autres dans `assets/editor/src/i18n.js`. `npm test` signale les chaînes qu'une nouvelle version de Puck ajouterait sans traduction.
