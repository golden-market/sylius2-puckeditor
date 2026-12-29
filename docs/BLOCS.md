# Guide de l'éditeur de pages et des blocs

Pour les personnes qui rédigent les pages de la boutique. Aucune connaissance technique n'est nécessaire.

> Premier jet, à valider.

Les libellés ci-dessous sont ceux de l'interface en français. L'éditeur suit la langue de votre compte administrateur (français ou anglais).

## Créer une page

1. Menu **Contenu > Pages**, puis créer une page.
2. Remplir le **code** (identifiant interne, sans espace), cocher les **canaux**, puis le **nom** et le **slug** (la fin de l'adresse) pour chaque langue voulue. La méta-description et les mots-clés sont facultatifs.
3. Enregistrer, puis cliquer sur **Modifier le contenu** pour la langue à rédiger. Chaque langue a son propre contenu.

**Contenu > Arbre des pages** montre la hiérarchie et permet de monter ou descendre une page. La page parente se choisit dans le formulaire de la page.

## L'écran d'édition

| Zone | Rôle |
|---|---|
| Colonne de gauche | **Blocs** à glisser sur la page ; **Structure** pour retrouver et sélectionner un bloc |
| Centre | La page ; les icônes du haut changent la taille d'écran (mobile, tablette, ordinateur) |
| Colonne de droite | Les réglages du bloc sélectionné |
| En haut | État de la page et actions |

- **Ajouter** un bloc : le glisser depuis la gauche.
- **Déplacer** un bloc : le glisser dans la page ou dans la structure.
- **Dupliquer ou supprimer** : sélectionner le bloc, puis utiliser les icônes qui apparaissent au-dessus.
- **Annuler / Rétablir** : les flèches près du titre.

## Brouillon et publication

- L'éditeur enregistre un **brouillon** automatiquement. La boutique ne change pas tant que vous ne publiez pas.
- **Publier** met le brouillon en ligne. Des vérifications signalent les oublis (image sans texte alternatif, bouton sans lien, bloc vide…). « Publier quand même » reste possible.
- **Aperçu** montre le brouillon ; **Voir en boutique** montre la version publiée.
- **Historique** garde les 20 dernières versions publiées. « Restaurer en brouillon » la remet dans le brouillon : il faut ensuite publier.
- Si une autre personne a enregistré la même page entre-temps, l'éditeur vous le signale et n'écrase rien : copiez ce dont vous avez besoin, puis rechargez.

## Modèles

**Modèles** propose des points de départ. Un modèle **remplace** le contenu du brouillon.

| Modèle | Blocs posés |
|---|---|
| Page d'accueil thématique | Bannière, Tuiles de catégories, Produits (nouveautés), Barre de réassurance |
| Page de marque | Titre, Texte, Produits d'une catégorie |
| Guide d'achat | Titre, Texte, Tableau comparatif, Questions et réponses |
| Texte légal | Titre, Texte |

## Réglages communs

- **Liens** : saisir une adresse (`https://…`, `/…`, `mailto:…`, `tel:…`, `#…`) ou utiliser **Chercher dans la boutique** (page, catégorie, produit). Toute autre forme est ignorée. Si le slug de la cible change, le lien est à refaire.
- **Images** : « Choisir une image » ouvre la bibliothèque (voir plus bas), ou saisir une adresse.
- **Couleurs** : pastilles du thème, « Autre couleur », ou « Par défaut ».

## Blocs partagés (menu Contenu → Blocs)

Un bloc partagé est un contenu écrit une fois et affiché par son **code** : bandeau, encart, texte répété sur plusieurs pages.

1. **Nouveau bloc** : code (définitif), nom, activé, canaux. Enregistrez.
2. **Modifier le contenu** pour chaque langue, avec le même éditeur que les pages, puis **Publier**.

Le bloc s'affiche là où un modèle de la boutique l'appelle (les codes prévus sont listés dans le formulaire), ou là où on l'insère avec le composant **Bloc partagé**. Rien n'apparaît s'il est désactivé, absent du canal ou pas encore publié dans la langue. Un bloc n'a ni historique de versions ni modèles de page.

## Les blocs

### Contenu

| Bloc | À quoi il sert | Réglages | À savoir |
|---|---|---|---|
| **Titre** | Titres de la page | texte, niveau H1 à H6, alignement, couleur | un seul H1 par page |
| **Texte** | Paragraphes mis en forme : gras, listes, liens, tableaux existants | contenu, alignement, marge intérieure, couleurs, bordure | |
| **Image** | Une image, avec lien éventuel | image, texte alternatif, légende, lien, nouvelle fenêtre, largeur (100 à 25 %), alignement, coins arrondis | renseigner le texte alternatif |
| **Bouton** | Un appel à l'action | libellé, lien, style, taille, alignement, nouvelle fenêtre | n'apparaît que s'il a un libellé **et** un lien |
| **Bannière** | Grande zone d'accroche en haut de page | image, image sur mobile, texte alternatif, titre, texte, bouton, alignement, hauteur | mettre le message dans le titre et le texte, pas dans l'image ; le texte alternatif reste vide si l'image est décorative |
| **Introduction de section** | Surtitre, titre et texte en tête de section | surtitre, titre, texte, ancre | avec un surtitre, c'est lui le titre principal de la section |
| **Image et liste numérotée** | Présenter une offre ou des services en points numérotés | image, texte alternatif, titre, surtitre, points (titre et texte), note, fond, ancre | les points vides ne sont pas affichés ; la numérotation est automatique |
| **Noms sur deux colonnes** | Liste de villes, de points de vente, de partenaires | nom de la liste, noms, image sous la liste, ancre | les noms se répartissent seuls entre les deux colonnes |
| **Questions et réponses** | Questions repliables | titre, liste de questions et réponses | fermées en boutique, ouvertes dans l'éditeur |
| **Téléchargements** | Liste de fichiers | titre, fichiers : nom, adresse, description | « Choisir un fichier » ouvre la bibliothèque de documents, ou saisir une adresse. Un fichier envoyé est accessible à toute personne qui connaît son adresse |

### Mise en page

| Bloc | À quoi il sert | Réglages | À savoir |
|---|---|---|---|
| **Grille** | Placer des blocs côte à côte | colonnes (1 à 4), colonnes sur mobile (1 ou 2), espacement | glisser les blocs à l'intérieur de la grille |
| **Espace** | Aérer ou séparer | hauteur en pixels (0 à 500), trait | |

### Produits

Ces blocs lisent le catalogue : prix, noms et images restent à jour. Un produit n'apparaît que s'il est **activé**, **dans le canal** et avec **au moins une variante activée et en stock** (ou sans suivi de stock) ; sinon l'éditeur l'indique. Une grille en « nouveautés » ou « catégorie » prend les produits suivants pour garder son nombre.

| Bloc | À quoi il sert | Réglages | À savoir |
|---|---|---|---|
| **Produits** | Grille ou carrousel de produits | titre, source (nouveautés, une catégorie, mon choix), nombre (1 à 24), colonnes, affichage | la catégorie inclut ses sous-catégories ; « mon choix » garde votre ordre |
| **Produit à la une** | Mettre un produit en avant | produit, côté de l'image, libellé du bouton | le bouton mène à la fiche produit, sans ajout au panier |
| **Tuiles de catégories** | Accès aux catégories | jusqu'à 12 catégories, colonnes | l'image est la première de la catégorie, s'il y en a une |
| **Tableau comparatif** | Comparer des produits | deux à quatre produits | les lignes viennent des attributs des produits |
| **Tableau de produits** | Présenter une gamme ligne par ligne | titre, titre de la colonne produit, titres des colonnes, lignes : produit, nom de remplacement, une cellule par colonne | image, nom et lien viennent du catalogue ; la ligne d'un produit non vendu est masquée ; en fiches empilées sur téléphone |
| **Image à produits** | Une photo avec des points cliquables | image, texte alternatif, points : produit et position depuis la gauche et le haut (%) | le nom du produit apparaît au survol |

Pour chercher un produit ou une catégorie, taper son nom ou son code. Les flèches changent l'ordre.

### Tableau

| Bloc | Usage | Réglages | À savoir |
|---|---|---|---|
| **Tableau** | Délais, tarifs, étapes | titre, titres des colonnes, lignes : une cellule par colonne (texte, lien, image) | sans aucun titre de colonne, pas d'en-tête ; en fiches empilées sur téléphone |

### Vidéo

| Bloc | Usage | Réglages | À savoir |
|---|---|---|---|
| **Vidéo** | Montrer une vidéo | adresse, titre | YouTube (domaine `youtube-nocookie.com`), Vimeo ou fichier MP4/WebM ; la vidéo suit la largeur disponible |

### Confiance et marketing

| Bloc | À quoi il sert | Réglages | À savoir |
|---|---|---|---|
| **Barre de réassurance** | Livraison, retours, paiement… | points : titre, texte, pictogramme | jusqu'à 4 par ligne sur ordinateur |
| **Logos** | Marques ou partenaires | logos : image, nom, lien | le nom sert de texte alternatif |
| **Bandeau promotionnel** | Message temporaire | texte, lien, dates « à partir du » et « jusqu'au », couleurs | dates au format `AAAA-MM-JJ`, incluses, selon l'heure du serveur |

## La bibliothèque d'images

- Choisir un dossier, chercher par nom de fichier, parcourir les pages (les images récentes d'abord).
- **Envoyer une image** (ou la glisser sur la fenêtre) : JPEG, PNG, GIF ou WebP. Certains dossiers sont en lecture seule.
- **Texte alternatif** : le champ sous chaque image. Il décrit l'image pour les personnes qui ne la voient pas. Il est propre à chaque langue.
- Quand vous choisissez l'image dans **Image**, **Image à produits** ou **Logos**, ce texte remplit le bloc, sauf si vous en avez écrit un autre.
- Modifier le texte dans la bibliothèque ne change pas les blocs déjà en place.
- La bibliothèque ne permet ni de supprimer ni de renommer un fichier.

## Avant de publier

- [ ] Un seul titre H1.
- [ ] Un texte alternatif sur chaque image utile.
- [ ] Chaque bouton a un libellé et un lien.
- [ ] Les liens ont été essayés.
- [ ] La page a été regardée en taille mobile.
- [ ] Les dates du bandeau promotionnel sont justes.
- [ ] Le contenu (prix annoncés, promesses, mentions) a été relu par la personne responsable.
