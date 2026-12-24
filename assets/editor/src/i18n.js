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
  'Unsaved changes will be lost.': 'Les modifications non enregistrées seront perdues.',
};

export const translator = (locale) => (key) => (String(locale).startsWith('fr') ? FR[key] || key : key);
