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
- Éditeur : `@puckeditor/core` 0.24.3, licence MIT (emergence : ^0.21.2).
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

Button et Hero sont faits (jalon 9) ; les autres restent à faire.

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
   **Fait** (`assets/editor/test/roundtrip.mjs`, sans navigateur), sur les 2 115 fragments des blocs 2, 4, 5 et 6 de l'ancienne base, tous statuts :

   | Configuration | Fragments avec une perte d'élément | Fragments dont le texte est mis en forme autrement |
   |---|---|---|
   | Puck par défaut | 647 | 593 |
   | Puck + `assets/editor/src/richtext.js` | 66 | 9 |

   Aucun texte modifié. Les 9 écarts restants portent sur la police (8) et la couleur (1). Le bloc TextBlock utilisera donc le champ riche de Puck avec ces extensions (`tiptap.extensions`).

   Non vérifié : le rendu visuel (l'éditeur ajoute des `<p>` dans les `div` et les cellules, ce qui peut changer les espacements) et la saisie dans l'éditeur à l'écran. À contrôler au jalon 4.
3. **Entité, admin et arbre.** *Fini quand :* on crée et déplace une page à trois niveaux.
   **Fait** : entité traduisible (code, activation, parent, position, canaux), liste et formulaire dans l'admin, arbre avec déplacement. Vérifié par `tests/Functional/AdminPageTreeTest.php` : trois niveaux créés, page montée et rattachée ailleurs, boucle de parents impossible via le formulaire, déplacement refusé sans jeton CSRF, liste inaccessible sans connexion. PHPStan et ECS sans erreur.
   Non vérifié : l'apparence des écrans dans un navigateur, et le plugin installé dans une vraie boutique (jalon 6). La boutique n'affiche pas encore les pages (jalon 4).
4. **Éditeur et les cinq blocs v1.** *Fini quand :* éditeur, aperçu et boutique donnent le même résultat.
   **Fait** : éditeur Puck précompilé (`public/editor`), blocs Heading, TextBlock, Image, Grid et Spacer avec rendu Twig Bootstrap 5, enregistrement, aperçu, page boutique `/pages/{slug}`.
   Vérifié : même HTML côté éditeur et Twig sur une page d'exemple (`npm test` puis `ContentRendererTest`) ; dans un navigateur (Chromium, application de test), même affichage à l'écran dans l'éditeur, l'aperçu et la boutique, deux colonnes comprises ; un contenu ancien avec `div`, classes, couleurs et tableau est conservé après saisie et enregistrement (les couleurs passent en `rgb()`, les cellules reçoivent un `<p>`, le tableau un `colgroup`).
   Non vérifié : Firefox et Safari, l'affichage sur mobile, le thème de burdin-store (jalon 6).
   Blocs volontairement réduits par rapport à emergence, à compléter à la demande : Image sans légende superposée, voile, effet au survol, ratio ni cadre ; Grid sans couleur de fond ni largeur de conteneur ; Heading sans cadre ni marges ; TextBlock sans titre ; Spacer vertical seulement.
5. **Médias.** *Fini quand :* une image est envoyée puis choisie dans un bloc.
   **Fait** : bibliothèque d'images dans l'éditeur, dossiers du projet configurables (lecture seule ou envoi), recherche, pagination, envoi (voir README).
   Vérifié : `MediaLibraryTest` (sorties de dossier et liens refusés, faux fichiers image et SVG refusés, jeton CSRF, connexion requise) ; dans Chromium, une image envoyée, choisie dans un bloc, enregistrée et affichée en boutique. Listage d'un dossier réel de 23 829 images : moins d'une demi-seconde par requête sur le poste de développement.
   Non fait : vignettes, suppression et renommage, écran d'administration séparé, insertion d'image depuis la bibliothèque à l'intérieur d'un bloc de texte.
6. **Installation dans burdin-store** et import des pages (item 5e, spec à réécrire).
   **Installé** dans burdin-store (branche `feature/puck-editor`, base de développement) : pages boutique vérifiées sur les canaux CE et DFE avec le catalogue réel. L'éditeur dans l'admin reste à vérifier à la main. L'import des anciennes pages reste à faire.
7. **Brouillon et publication.** **Fait** : brouillon enregistré automatiquement, publication, historique des 20 dernières versions, refus en cas de modification simultanée.
8. **Blocs produits.** **Fait** : ProductGrid, FeaturedProduct, CategoryTiles, Comparison, ShoppableImage, rendus par le serveur, avec recherche de produits et de catégories.
9. **Autres blocs.** **Fait** : Hero, Button, Reassurance, Faq, Logos, PromoBanner, Downloads, et recherche de liens.
10. **Confort d'édition.** **Fait** : modèles de page, contrôles avant publication, familles de blocs, pastilles de couleur, glisser-déposer d'images.

Vérifié (jalons 7 à 10) : tests PHPUnit, PHPStan, ECS, test de parité ; dans Chromium, modèle appliqué, produits et catégories choisis, publication, restauration, conflit, affichage en boutique de tous les blocs sauf Heading seul, Logos, Reassurance hors modèle et les images de Hero.

Non vérifié à l'écran : glisser-déposer, pastilles de couleur, changement de langue, « View in shop », Firefox et Safari, thème de burdin-store.

Non fait :

- réglages de la page (titre, slug, SEO) dans le panneau de droite, image de partage, dates de publication ;
- formulaire (newsletter, contact, devis) ;
- ajout au panier depuis FeaturedProduct (le bloc renvoie vers la fiche produit) ;
- logos de marques tirés des données du projet ;
- barre d'actions sur une seule ligne sur un écran de 1 440 px.

11. **Français, vignettes et textes alternatifs.** **Fait** : Puck passé en 0.24.3 pour son option `dictionary`, interface en français, vignettes, texte alternatif par langue.
    Vérifié : PHPUnit (dont `MediaDetailsTest`), PHPStan, ECS, `npm test` ; dans Chromium, infobulles et libellés en français, vignette, saisie du texte alternatif puis reprise dans un bloc, et rejeu des scénarios précédents (modèle, publication, restauration, conflit, texte riche).
    Non vérifié : reprise du texte alternatif dans Image et Logos à l'écran (seule Image à produits a été essayée), envoi d'une image par la bibliothèque après la mise à jour.

12. **Bibliothèque de documents.** **Fait** : dossiers `type: documents`, choix d'un fichier dans le bloc Téléchargements.
    Vérifié : PHPUnit, PHPStan, ECS, `npm test` ; dans Chromium, choix d'un PDF. Non vérifié à l'écran : envoi d'un document.

## À confirmer

- Droit de réutiliser le code d'emergence : confirmé. Répartition des blocs : validée.
- Ajout de blocs par un projet : prototypé au jalon 4 (voir README). À confirmer sur un premier cas réel.
