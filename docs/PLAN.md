# Plan du plugin Puck pour Sylius 2

Premier jet, à valider. Source des blocs : projet `emergence` (`assets/js/app/puck-editor`, `templates/page_builder`).

## Décidé

- Paquet `golden-market/sylius2-puckeditor`, dépôt `github.com/golden-market/sylius2-puckeditor`.
- Réservé à nos projets (licence propriétaire).
- Choisir dans les blocs d'emergence ceux qu'il faut maintenant et plus tard.
- Adapter les rendus Twig et les composants de l'éditeur au framework CSS de Sylius 2.

## Cible technique

- Sylius 2.2 et 2.3 (cuisinstore : 2.2.9 ; burdin-store : 2.3.6).
- CSS : Bootstrap 5 en boutique, Tabler en admin (burdin-store : Bootstrap 5.3.9, Tabler 1.4.0).
- Éditeur : `@puckeditor/core` (emergence : ^0.21.2, licence MIT).
- Assets **précompilés** dans le plugin : une boutique n'a besoin ni de React ni d'un outil de build particulier.

## Blocs

### Version 1 : nécessaires à l'import des pages Burdin

| Bloc | Contenu ancien correspondant (`cms_content.cnt_template` : nombre de blocs) |
|---|---|
| Heading | 1 : 1 412 (niveaux h1 à h3) |
| TextBlock | 2 : 160 ; 4 : 1 861, dont 662 avec une image |
| Image | 3 : 194, et les images dans les textes |
| Grid | 5 : 22 (2 colonnes) ; 6 : 18 (3 colonnes) |
| Spacer | 7 : 117 |

Comptages sur toute la table, tous statuts confondus. Aucun bloc n'est marqué « mobile » (`cnt_mobile = 1`). Aucune vidéo, iframe ni formulaire. 20 blocs contiennent un tableau.

### Version 2 : pages de présentation, sans données propres à un projet

Button, CallToAction, Card, Hero, SplitHero, Accordion, Slider, PhotoGallery, Quote, VideoEmbed, Flex, FlexGrid.

Button, CallToAction et Card choisissent des liens par une API d'emergence : à remplacer par un sélecteur de pages, produits et taxons Sylius.

### Plus tard, à la demande

PricingTable, StatsCounter, TeamMember, ClientLogos, Map, Document, NewsletterSignup.

### À ne pas porter tels quels : ils dépendent des données d'emergence

| Bloc | Suite possible |
|---|---|
| ProductCard | à réécrire sur les produits Sylius (utile pour une boutique) |
| ArticleList, BlogPost | seulement si le plugin gère un jour des articles |
| TestimonialCarousel | demande une notion de témoignage |
| FormHolder, ContactForm (non enregistré) | les formulaires restent au projet hôte |
| BlockTypeSelector | rôle à vérifier avant décision |

## Passage de Bulma à Bootstrap 5

| Bulma (emergence) | Bootstrap 5 |
|---|---|
| `columns` / `column is-6` | `row` / `col-md-6` |
| `button is-primary` | `btn btn-primary` |
| `title is-3` | `h3` |
| `has-text-centered` | `text-center` |
| `box` | `card` + `card-body` |
| `notification` | `alert` |

- **Espacements :** `m-*` et `p-*` existent dans les deux, mais pas avec la même échelle : à convertir, pas à recopier.
- **Données enregistrées :** emergence stocke des noms de classes Bulma dans les propriétés des blocs. Le plugin stockera des valeurs neutres (nombre de colonnes, niveau de titre, taille d'espace) que seuls les rendus traduisent en classes.
- **Aperçu :** charger le CSS de la boutique dans la zone d'aperçu de Puck pour que l'éditeur ressemble au site.

## Contenu du plugin

- Entité `Page` : traductions (slug, titre, méta, contenu JSON), parent et position, canaux, activation. Extensible par le projet (ex. `oldId`).
- Admin : liste, arbre, éditeur, aperçu, enregistrement.
- Médias : envoi et choix d'images propres au plugin (emergence utilise Artgris, absent de Sylius).
- Rendus Twig surchargeables par le projet.
- Migrations, routes, traductions FR et EN. Routes boutique activables séparément.

## Sécurité

Routes d'édition réservées aux administrateurs, jeton CSRF à l'enregistrement, envoi de fichiers limité aux images (type vérifié d'après le contenu). Le texte riche est rendu en HTML : seuls des administrateurs peuvent le saisir.

## Jalons

1. **Squelette** (à partir de `sylius/plugin-skeleton`). *Fini quand :* le plugin s'installe dans son application de test.
   **Fait** : conteneur valide, plugin chargé, base de test migrée. Assets et écrans non vérifiés.
2. **Essai du texte riche.** *Fini quand :* un bloc ancien avec tableau, images et classes est ouvert puis enregistré sans perte. Risque non vérifié : l'éditeur de texte peut supprimer ce HTML.
   **Fait** (`tests/richtext`, sans navigateur), sur les 2 115 fragments des blocs 2, 4, 5 et 6 de l'ancienne base, tous statuts :

   | Configuration | Fragments avec une perte d'élément | Fragments dont le texte est mis en forme autrement |
   |---|---|---|
   | Puck par défaut | 647 | 593 |
   | Puck + `tests/richtext/extensions.js` | 66 | 9 |

   Aucun texte modifié. Les 9 écarts restants portent sur la police (8) et la couleur (1). Le bloc TextBlock utilisera donc le champ riche de Puck avec ces extensions (`tiptap.extensions`).

   Non vérifié : le rendu visuel (l'éditeur ajoute des `<p>` dans les `div` et les cellules, ce qui peut changer les espacements) et la saisie dans l'éditeur à l'écran. À contrôler au jalon 4.
3. **Entité, admin et arbre.** *Fini quand :* on crée et déplace une page à trois niveaux.
   **Fait** : entité traduisible (code, activation, parent, position, canaux), liste et formulaire dans l'admin, arbre avec déplacement. Vérifié par `tests/Functional/AdminPageTreeTest.php` : trois niveaux créés, page montée et rattachée ailleurs, boucle de parents impossible via le formulaire, déplacement refusé sans jeton CSRF, liste inaccessible sans connexion. PHPStan et ECS sans erreur.
   Non vérifié : l'apparence des écrans dans un navigateur, et le plugin installé dans une vraie boutique (jalon 6). La boutique n'affiche pas encore les pages (jalon 4).
4. **Éditeur et les cinq blocs v1.** *Fini quand :* éditeur, aperçu et boutique donnent le même résultat.
5. **Médias.** *Fini quand :* une image est envoyée puis choisie dans un bloc.
6. **Installation dans burdin-store** et import des pages (item 5e, spec à réécrire).

## À confirmer

- Droit de réutiliser le code d'emergence : confirmé. Répartition des blocs : validée.
- Comment un projet ajoute ses propres blocs à un éditeur précompilé (à prototyper au jalon 4).
