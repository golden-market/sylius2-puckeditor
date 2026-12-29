# Installation et configuration

Pour la personne qui ajoute le plugin à une boutique Sylius. L'utilisation de l'éditeur est décrite dans [BLOCS.md](BLOCS.md).

> Premier jet, à valider. La procédure a été établie à partir du code du plugin et de son application de test. Déroulée une fois, le 24/12/2026, sur la base de développement de burdin-store (Sylius 2.3, PHP 8.5.4, MySQL 8.4). Ailleurs, la suivre d'abord sur une copie, avec une sauvegarde de la base.

## Prérequis

| Élément | Demandé | Essayé |
|---|---|---|
| Sylius | 2.2 ou plus | 2.3 (application de test) |
| PHP | 8.2 ou plus | 8.5.4 |
| Base de données | MySQL ou MariaDB | MySQL 8.4 (MariaDB non essayé) |
| Thème boutique | Bootstrap 5 (thème Sylius par défaut) | thème par défaut |
| Extensions PHP | `gd` et `exif` conseillées (vignettes) | |

Le dépôt `golden-market/sylius2-puckeditor` est public : ni clé SSH ni jeton ne sont demandés.

Ni Node ni compilation : l'éditeur est livré déjà construit.

## 1. Installer le paquet

À la racine de la boutique :

```bash
composer config repositories.puckeditor vcs https://github.com/golden-market/sylius2-puckeditor.git
composer require golden-market/sylius2-puckeditor:dev-main
```

La première commande ajoute ceci à `composer.json` :

```json
"repositories": [
    { "name": "puckeditor", "type": "vcs", "url": "https://github.com/golden-market/sylius2-puckeditor.git" }
]
```

Aucune version étiquetée n'existe pour l'instant : `dev-main` installe la branche principale, et `composer.lock` fige le commit installé.

## 2. Déclarer le bundle

Symfony Flex l'ajoute de lui-même pendant `composer require`. Vérifier que `config/bundles.php` contient la ligne suivante, et l'ajouter sinon :

```php
GoldenMarket\SyliusPuckEditorPlugin\GoldenMarketSyliusPuckEditorPlugin::class => ['all' => true],
```

## 3. Importer la configuration

Créer `config/packages/golden_market_puck_editor.yaml` :

```yaml
imports:
    - { resource: "@GoldenMarketSyliusPuckEditorPlugin/config/config.yaml" }
```

## 4. Importer les routes

Créer `config/routes/golden_market_puck_editor.yaml` :

```yaml
golden_market_puck_editor_admin:
    resource: "@GoldenMarketSyliusPuckEditorPlugin/config/routes/admin.yaml"

golden_market_puck_editor_shop:
    resource: "@GoldenMarketSyliusPuckEditorPlugin/config/routes/shop.yaml"
    prefix: /{_locale}
    requirements:
        _locale: ^[A-Za-z]{2,4}(_([A-Za-z]{4}|[0-9]{3}))?(_([A-Za-z]{2}|[0-9]{3}))?$
```

- Les écrans d'administration se placent d'eux-mêmes sous le préfixe admin de la boutique, donc derrière sa connexion.
- Les pages sont servies sur `/{_locale}/pages/{slug}`. La partie `prefix` et `requirements` doit suivre ce que fait `config/routes/sylius_shop.yaml`.

## 5. Base de données et fichiers publics

```bash
bin/console doctrine:migrations:migrate
bin/console assets:install
bin/console cache:clear
```

Les migrations créent des tables préfixées `golden_market_puck_`.

## 6. Vérifier

1. L'admin affiche le menu **Contenu**, avec **Pages** et **Arbre des pages**.
2. Créer une page : code, canaux, nom et slug, puis enregistrer.
3. « Modifier le contenu » ouvre l'éditeur.
4. Ajouter un bloc, cliquer sur **Publier**, ouvrir `/{_locale}/pages/{slug}`.
5. Dans la bibliothèque d'images, envoyer une image et vérifier qu'elle s'affiche.

Une page n'est visible que si elle est **activée**, rattachée au **canal** courant et **publiée** dans la langue demandée.

## Configuration

Tout est facultatif, dans le même fichier qu'à l'étape 3.

### Images

Sans réglage, les envois vont dans `public/media/puck`. Ce dossier doit être accessible en écriture par le serveur web **et conservé d'un déploiement à l'autre**.

```yaml
golden_market_sylius_puck_editor:
    media:
        max_upload_size: 5000000   # octets (valeur par défaut) ; upload_max_filesize et post_max_size de PHP s'appliquent aussi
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
            documents:
                label: 'Documents'
                path: '%kernel.project_dir%/public/media/doc'
                url: '/media/doc'
                writable: true
                type: documents     # images par défaut
```

- `flat: true` montre d'un bloc les fichiers de tous les sous-dossiers, les plus récents d'abord, sans les dossiers. À utiliser pour `public/media/image`, où Sylius range les images produits dans des dossiers aux noms illisibles. La recherche porte sur les noms de fichiers : avec des noms tirés des produits (comme dans l’import de burdin-store), taper le nom du produit les trouve.
- Les dossiers `images` servent aux champs image ; les dossiers `documents` au bloc Téléchargements.
- Documents acceptés à l'envoi : PDF, Word, Excel, PowerPoint, OpenDocument, texte, CSV et ZIP, type vérifié d'après le contenu. Ils sont publics dès l'envoi : ne pas y déposer de document confidentiel.

- Dès qu'un dossier est déclaré, seuls les dossiers listés sont montrés.
- `url` doit être servie par le serveur web : le plugin ne sert pas les fichiers d'origine lui-même.
- Envois d'images limités à JPEG, PNG, GIF et WebP, type vérifié d'après le contenu ; un fichier existant n'est jamais écrasé. Pas de SVG.
- Vignettes de 320 px au plus, gardées dans le cache de l'application. Sans `gd`, ou au-delà de 24 millions de pixels, le fichier d'origine est montré.

### Couleurs du thème

Les champs couleur proposent les couleurs Bootstrap par défaut. Pour celles de la boutique :

```yaml
golden_market_sylius_puck_editor:
    colors: ['#212529', '#0d6efd', '#ffffff']
```

## Appeler un bloc partagé dans un modèle

```twig
{{ puck_block('bandeau') }}
{# {montant} est remplacé dans le texte ; avec null, un bloc qui l'utilise n'est pas affiché #}
{{ puck_block('bandeau', {montant: montant}) }}
```

Pour lister les emplacements de la boutique dans le formulaire des blocs :

```yaml
golden_market_sylius_puck_editor:
    block_slots:
        bandeau: 'Haut de page'   # code : clé de traduction ou texte
```

## Adapter à un projet

### Modifier le rendu d'un bloc

Copier le gabarit du plugin (`templates/shop/block/`) dans `templates/bundles/GoldenMarketSyliusPuckEditorPlugin/shop/block/` et l'adapter. L'aperçu des blocs produits suit ce changement. Les autres blocs ont un second rendu dans l'éditeur, qui ne change pas : l'écran d'édition peut alors différer de la boutique.

### Ajouter un bloc

1. Le rendu Twig, qui reçoit la variable `props` :

```yaml
golden_market_sylius_puck_editor:
    blocks:
        Notice: 'block/notice.html.twig'
```

2. Le bloc dans l'éditeur : créer `templates/bundles/GoldenMarketSyliusPuckEditorPlugin/admin/editor/edit.html.twig`, qui étend `@!GoldenMarketSyliusPuckEditorPlugin/admin/editor/edit.html.twig` et remplit le bloc `blocks_script` avec un script :

```js
GoldenMarketPuckEditor.blocks.Notice = {
  label: 'Encart',
  fields: { text: { type: 'text' } },
  render: ({ text }) => GoldenMarketPuckEditor.React.createElement('div', { className: 'alert alert-info' }, text),
};
```

Le sélecteur d'images du plugin est disponible : `fields: { image: GoldenMarketPuckEditor.imageField('Image') }`.

## Mettre à jour

```bash
composer update golden-market/sylius2-puckeditor
bin/console doctrine:migrations:migrate
bin/console assets:install
bin/console cache:clear
```

## En cas de problème

| Constat | À vérifier |
|---|---|
| `composer require` ne trouve pas le paquet, ou erreur 404 sur `api.github.com` | adresse du dépôt, et dépôt toujours public |
| Composer demande un jeton GitHub | limite de requêtes anonymes de l'API GitHub atteinte : réessayer plus tard ou configurer un jeton |
| L'éditeur reste vide | `bin/console assets:install` lancé, fichiers présents dans `public/bundles/goldenmarketsyliuspuckeditorplugin/` |
| Une page répond 404 | page activée, canal coché, publiée dans la langue, routes boutique importées |
| L'envoi d'image échoue | droits d'écriture sur le dossier, limites PHP, format |
| Pas de vignettes, chargement lent | extension `gd` |
| Un produit choisi n'apparaît pas | produit activé, présent dans le canal, avec au moins une variante activée |

## Limites connues

- Le contenu des blocs est saisi par des administrateurs et le texte riche est rendu en HTML : ne donner accès à l'éditeur qu'à des personnes de confiance.
- L'aperçu des blocs produits utilise le canal de la requête d'administration : sur une boutique à plusieurs canaux, prix et produits affichés dans l'éditeur peuvent différer de ceux d'un autre canal.
- Firefox et Safari n'ont pas été essayés.
