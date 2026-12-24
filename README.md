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

## Installation d'une version qui change la base

```bash
bin/console doctrine:migrations:migrate
bin/console assets:install
```

`Version20261224180000` ajoute le brouillon sur la traduction de page et la table des versions publiées ; `Version20261224200000` ajoute les textes alternatifs de la bibliothèque d'images.

## Brouillon et publication

- L'éditeur enregistre un **brouillon** tout seul ; la boutique ne change qu'à la **publication**.
- Avant de publier, l'éditeur signale par exemple les images sans texte alternatif. « Publish anyway » reste possible.
- « History » garde les 20 dernières versions publiées de chaque langue ; en restaurer une la remet dans le brouillon.
- Si une autre personne a enregistré la même page entre-temps, l'enregistrement est refusé et l'éditeur le signale.
- « Templates » propose des mises en page de départ (page d'atterrissage, page de marque, guide d'achat, texte légal).

## Blocs

| Famille | Blocs |
|---|---|
| Contenu | Heading, TextBlock, Image, Button, Hero, Faq, Downloads |
| Mise en page | Grid, Spacer |
| Produits | ProductGrid, FeaturedProduct, CategoryTiles, Comparison, ShoppableImage |
| Réassurance | Reassurance, Logos |
| Autre | PromoBanner |

- Les blocs produits enregistrent des **codes** de produits et de catégories. Seuls les produits activés, présents dans le canal et ayant une variante activée sont affichés.
- L'aperçu utilise le canal de la requête admin en cours : sur une boutique à plusieurs canaux, prix et produits peuvent différer d'un canal à l'autre.
- Les liens choisis par recherche sont enregistrés comme adresses : ils cassent si le slug de la cible change.
- Downloads demande l'adresse du fichier à la main : la bibliothèque n'envoie que des images.

## Couleurs

Les champs couleur proposent les couleurs Bootstrap par défaut. Pour celles du thème :

```yaml
golden_market_sylius_puck_editor:
    colors: ['#212529', '#0d6efd', '#ffffff']
```

## Langue de l'éditeur

L'interface suit la langue de l'administrateur : français ou anglais, y compris les libellés propres à Puck (`assets/editor/src/puckFr.js`). `npm test` signale les chaînes qu'une nouvelle version de Puck ajouterait sans traduction.

## Boutique

Les routes boutique (`config/routes/shop.yaml`, `/pages/{slug}`) s'importent séparément, en général sous le préfixe `/{_locale}`. Une page est visible si elle est activée et publiée dans le canal courant.

## Images

Le champ image de l'éditeur ouvre une bibliothèque : recherche par nom (sous-dossiers compris), parcours des dossiers, 48 images par page, les plus récentes d'abord, envoi d'une image. Sans configuration, les envois vont dans `public/media/puck`.

Pour montrer d'autres dossiers du projet :

```yaml
golden_market_sylius_puck_editor:
    media:
        max_upload_size: 5000000   # octets ; upload_max_filesize et post_max_size de PHP s'appliquent aussi
        directories:
            uploads:
                label: 'Pages'
                path: '%kernel.project_dir%/public/media/puck'
                url: '/media/puck'
                writable: true
            ancien_site:
                label: 'Ancien site'
                path: '%kernel.project_dir%/public/media/cms'
                url: '/media/cms'   # lecture seule par défaut
```

- Dès qu'un dossier est déclaré, seul ce qui est listé est montré (le dossier par défaut n'est plus ajouté).
- `url` doit être servie par le serveur web : le plugin ne sert pas les fichiers lui-même.
- Glisser une image dans la bibliothèque l'envoie aussi.
- Envois limités à JPEG, PNG, GIF et WebP, type vérifié d'après le contenu ; un fichier existant n'est jamais écrasé. Pas de SVG.
- Ni suppression ni renommage.
- Vignettes : copies de 320 px au plus, créées à la première consultation et gardées dans le cache de l'application (`cache:clear` les efface). Elles demandent l'extension PHP GD ; sans elle, ou au-delà de 24 millions de pixels, le fichier d'origine est montré. `exif` redresse les photos prises de côté.
- Texte alternatif : saisi sous chaque image, **par langue de contenu**, et conservé en base (les fichiers ne sont pas modifiés, les dossiers en lecture seule l'acceptent aussi). Choisir l'image dans Image, Image à produits ou Logos remplit le champ du bloc ; un texte écrit à la main dans le bloc n'est pas remplacé. Modifier le texte dans la bibliothèque ne met pas à jour les blocs déjà en place.
- Le texte est lié à l'adresse de l'image : déplacer ou renommer le fichier le détache.
- Les dossiers accessibles en écriture sont à conserver d'un déploiement à l'autre.

Un bloc d'un projet peut utiliser le même champ : `fields: { image: GoldenMarketPuckEditor.imageField('Image') }`.

### Ajouter un bloc dans un projet

1. Le rendu Twig :

```yaml
golden_market_sylius_puck_editor:
    blocks:
        Notice: 'block/notice.html.twig'   # reçoit la variable `props`
```

2. Le bloc dans l'éditeur : créer `templates/bundles/GoldenMarketSyliusPuckEditorPlugin/admin/editor/edit.html.twig`, qui étend `@!GoldenMarketSyliusPuckEditorPlugin/admin/editor/edit.html.twig` et remplit le bloc `blocks_script` avec un script qui fait :

```js
GoldenMarketPuckEditor.blocks.Notice = {
  label: 'Encart',
  fields: { text: { type: 'text' } },
  render: ({ text }) => GoldenMarketPuckEditor.React.createElement('div', { className: 'alert alert-info' }, text),
};
```

## Admin

Menu « Contenu » : **Pages** (`/admin/puck-pages`) et **Arbre des pages** (`/admin/puck-pages/tree`). L'éditeur s'ouvre par « Modifier le contenu » sur une page enregistrée, une fois par langue.
