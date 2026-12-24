// Labels of the blocks; English is the key. Puck's own interface stays in English.
const FR = {
  Heading: 'Titre', Text: 'Texte', Level: 'Niveau', Alignment: 'Alignement', Left: 'Gauche', Centre: 'Centre', Right: 'Droite',
  Justified: 'Justifié', 'Text colour': 'Couleur du texte', 'Background colour': 'Couleur de fond', Content: 'Contenu',
  Padding: 'Marge intérieure', None: 'Aucune', Small: 'Petite', Normal: 'Normale', Large: 'Grande', Border: 'Bordure',
  No: 'Non', Yes: 'Oui', Image: 'Image', 'Image address': "Adresse de l'image", 'Alternative text': 'Texte alternatif',
  Caption: 'Légende', Link: 'Lien', 'Open in a new window': 'Ouvrir dans une nouvelle fenêtre', Width: 'Largeur',
  'Rounded corners': 'Coins arrondis', 'No image': 'Aucune image', Grid: 'Grille', Columns: 'Colonnes',
  'Columns on mobile': 'Colonnes sur mobile', Gap: 'Espacement', Spacer: 'Espace', 'Height (px)': 'Hauteur (px)', Line: 'Trait',
  Save: 'Enregistrer', Preview: 'Aperçu', Back: 'Retour', 'Saving…': 'Enregistrement…', 'Page saved.': 'Page enregistrée.',
  'The page could not be saved.': "La page n'a pas pu être enregistrée.",
  'Choose an image': 'Choisir une image', 'Change the image': "Changer d'image", 'Remove the image': "Retirer l'image",
  'Or type its address': 'Ou saisir son adresse', 'Image library': "Bibliothèque d'images", Close: 'Fermer', Directory: 'Dossier',
  Search: 'Rechercher', 'Search by file name': 'Rechercher par nom de fichier', Upload: 'Envoyer une image', 'Sending…': 'Envoi…',
  'Parent folder': 'Dossier parent', 'No image found.': 'Aucune image trouvée.', 'Loading…': 'Chargement…', Previous: 'Précédent',
  Next: 'Suivant', 'Images found:': 'Images trouvées :', 'Read only': 'Lecture seule',
  'The search stopped early: refine it.': 'La recherche a été interrompue : précisez-la.',
  'This directory is not available.': "Ce dossier n'est pas disponible.", 'Uploads are not allowed here.': "L'envoi n'est pas autorisé ici.",
  'No file was received.': "Aucun fichier n'a été reçu.", 'This file is too large.': 'Ce fichier est trop lourd.',
  'Only JPEG, PNG, GIF and WebP images can be sent.': 'Seules les images JPEG, PNG, GIF et WebP peuvent être envoyées.',
  'The server cannot write in this directory.': 'Le serveur ne peut pas écrire dans ce dossier.',
  'The request failed. Reload the page if your session expired.': 'La demande a échoué. Rechargez la page si votre session a expiré.',
};

export const translator = (locale) => (key) => (String(locale).startsWith('fr') ? FR[key] || key : key);
