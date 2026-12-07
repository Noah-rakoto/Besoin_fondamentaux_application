# Lightqi UI

Style **éditorial de luxe**, clair : fond ivoire, noir encre, filets or champagne, titres en
Playfair Display, texte en Inter. Beaucoup d'air, champs soulignés, liens qui se soulignent au survol.
C'est le design d'origine de miniblog (avant Demon Sword).

## Fichiers
- `lightqi.css` : variables, base, en-tête, boutons, champs, filtres en pilules, posts, messages, formulaires, zone d'écriture, commentaires, bandeau admin
- `lightqi.js` : confirmation avant suppression, filtres envoyés au changement, fermeture des messages
- `demo.html` : page d'exemple (ouvre-la via un serveur local, ex. `npx serve` ou `php -S localhost:8000`)

## Intégration

### HTML / PHP (CodeIgniter, FlightPHP…)
```html
<link rel="stylesheet" href="/lightqi/lightqi.css">
<script type="module" src="/lightqi/lightqi.js"></script>

<body>
  <header class="entete">…</header>
  <main class="page">
    <h1 class="page__titre">Titre</h1>
    …
  </main>
</body>
```
Les polices Google sont importées en haut de `lightqi.css`. Si tu les charges déjà avec un `<link>`, retire la ligne `@import`.

### Vue (Vite / Ionic Vue) · React
```js
import './lightqi/lightqi.css';
import './lightqi/lightqi.js';          // active tout
```
Pour choisir ce qui s'active, mets `data-lq-manual` sur `<html>` puis :
```js
import { initConfirmation, initFiltres, initMessages, initLightqi } from './lightqi/lightqi.js';
initConfirmation();
```
Chaque fonction ne s'active qu'une fois, même si tu l'appelles deux fois.

## Personnaliser
Tout est dans le bloc `:root` en haut de `lightqi.css` :

| Variable | Rôle | Défaut |
|---|---|---|
| `--couleur-fond` | fond de page | `#FAF7F2` ivoire |
| `--couleur-texte` | texte, boutons pleins | `#1A1A1A` noir encre |
| `--couleur-secondaire` | dates, libellés | `#8A8178` taupe |
| `--couleur-accent` | liens, focus, filets | `#B89B5E` or champagne |
| `--couleur-danger` | suppression, erreurs | `#A4473B` |
| `--couleur-succes` | messages de succès | `#5E7A55` |
| `--couleur-filet` / `--couleur-ombre` | traits, ombres | |
| `--police-titre` / `--police-texte` | polices | Playfair Display / Inter |
| `--taille-titre-page`, `--taille-corps-post` | tailles | |
| `--largeur-contenu` | largeur de `.page` | `680px` |
| `--espace-xs` … `--espace-xl` | espacements | `.5rem` … `4rem` |
| `--rayon` | coins | `4px` |
| `--duree`, `--duree-apparition`, `--courbe` | animations | `250ms`, `500ms`, `ease-out` |

Une palette différente sur une seule zone : redéfinis les variables sur un conteneur
(`.ma-zone { --couleur-accent: #3d7bd9; }`), tout ce qui est dedans suit.

## Composants

### Mise en page
| Classe | Rôle |
|---|---|
| `entete`, `entete__logo`, `entete__nav`, `entete__lien`, `entete__form` | en-tête ; `entete__form` aligne un logout en `<form method="post">` |
| `page`, `page__titre` | contenu centré ; grand titre suivi d'un filet doré |
| `section__titre` | titre de section |
| `capitales` | petites capitales espacées (auteurs, dates, libellés) |
| `visuellement-cache` | texte pour lecteurs d'écran seulement |

### Boutons et liens
| Classe | Rôle |
|---|---|
| `bouton` | bouton plein noir, or au survol ; `:disabled` = envoi en cours |
| `bouton--contour` | contour (Annuler, Réactiver) |
| `bouton--danger` | action lourde (Suspendre) |
| `lien-discret` | lien taupe (Retour, Joindre un fichier) ; accepte un `<svg>` |
| `lien-supprimer` dans `form-supprimer` | « delete? », rouge au survol |
| `lien-modifier` | « edit », or au survol |
| `actions` | rangée `edit · delete?` |
| `etat` / `etat--danger` | pastille d'état (texte + couleur, jamais la couleur seule) |

### Champs et formulaires
| Classe | Rôle |
|---|---|
| `champ` | input / textarea soulignés, or au focus |
| `champ--erreur` | trait rouge |
| `formulaire`, `formulaire__groupe`, `formulaire__libelle`, `formulaire__erreur` | formulaire en grille, une erreur sous chaque champ |
| `formulaire__actions`, `formulaire__liens` | bouton + liens secondaires |
| `filtres`, `filtres__libelle`, `pilule-select` | filtre en pilule |
| `pilule`, `pilule__radio`, `pilule__texte` | boutons radio en pilules (asc / desc) |

### Contenu
| Classe | Rôle |
|---|---|
| `posts`, `post` | liste de blocs éditoriaux, apparition en cascade, levée au survol |
| `post__auteur` (`--moi`) | auteur ; `--moi` en or (« IT's YOU !!! ») |
| `post__lien` | lien qui couvre tout le bloc (les boutons du pied restent cliquables) |
| `post__texte`, `post__pied`, `post__date`, `post__image` | |
| `post--seul` | post sur sa page détail (non cliquable, texte plus grand) |
| `vide` | message « liste vide » en italique |
| `message` + `--succes` / `--erreur`, `message__texte`, `message__fermer` | message avec filet à gauche, fermable |
| `partage`, `partage__pied`, `partage__erreur`, `partage__actions` | zone d'écriture (textarea + envoyer) |
| `partage__joindre` (`--actif`), `partage__fichier`, `partage__fichier-nom` | « Joindre un fichier » : `<label>` qui contient un `<input type="file">` caché |
| `commentaires`, `commentaires__titre`, `commentaires__liste` | bloc commentaires |
| `commentaire`, `commentaire__auteur`, `commentaire__texte`, `commentaire__pied`, `commentaire__date` | commentaire décalé avec filet doré |
| `commentaire-form`, `commentaire-form__pied`, `commentaire-form__erreur` | ajout d'un commentaire |
| `espace__admin` | bandeau admin (état + Suspendre / Réactiver) |
| `detail__retour` | lien Retour au-dessus du titre |

## Comportements JS
| Balisage | Effet |
|---|---|
| `<form data-confirm="Supprimer ?">` | demande confirmation ; puis désactive les boutons (pas de double envoi) |
| tout `<form>` envoyé | ses boutons sont désactivés juste après l'envoi |
| `<form data-auto-submit>` | s'envoie quand un `<select>` ou un radio change |
| `<button class="message__fermer">` | retire le `.message` parent |

## Exemple : une carte de post
```html
<ul class="posts">
  <li class="post">
    <a class="post__auteur capitales" href="/?filtre=user-2">rakoto</a>
    <a class="post__lien" href="/publication/1"><p class="post__texte">Bonjour</p></a>
    <div class="post__pied">
      <time class="post__date capitales" datetime="2025-01-01">1 janvier 2025</time>
      <form class="form-supprimer" method="post" action="/publication/1/supprimer" data-confirm="Supprimer ?">
        <button class="lien-supprimer" type="submit">delete?</button>
      </form>
    </div>
  </li>
</ul>
```

## Accessibilité et mouvement
- Focus visible partout (filet or).
- `prefers-reduced-motion` : animations et transitions coupées.
- Moins de 600 px de large : en-tête et marges resserrés.
