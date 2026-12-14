/* =========================================================
   Perte de connexion (ES module, sans dépendance)
   - Bandeau  : #bandeau-hors-ligne affiché quand le navigateur est hors ligne
   - Envoi    : <form data-envoi-reseau> part avec fetch. Si l'envoi échoue,
                la page reste ouverte : saisie gardée, message et bouton « Réessayer »
   Sans JavaScript, le formulaire s'envoie normalement.
   Les textes sont dans le HTML (traduits côté serveur).
   ========================================================= */

/** Au-delà, la connexion est considérée comme perdue. */
const DELAI_MAX = 15000;

/** Affiche ou cache le bandeau selon l'état du navigateur. */
function majBandeau() {
  const bandeau = document.getElementById('bandeau-hors-ligne');
  if (bandeau) bandeau.hidden = navigator.onLine;
}

/** Affiche un des messages d'échec du formulaire ('reseau' ou 'serveur'), ou aucun (null). */
function montrerEchec(form, type) {
  const bloc = form.querySelector('[data-echec]');
  bloc.hidden = type === null;
  bloc.querySelectorAll('[data-echec-type]').forEach((texte) => {
    texte.hidden = texte.dataset.echecType !== type;
  });
}

function activerBoutons(form, actif) {
  form.querySelectorAll('button').forEach((bouton) => { bouton.disabled = !actif; });
}

/** Saisie refusée par le serveur : remplace la carte par celle de la réponse (erreurs par champ). */
function afficherErreurs(form, html) {
  const recu = new DOMParser().parseFromString(html, 'text/html').querySelector('form[data-envoi-reseau]');
  if (!recu) return false;
  form.closest('.card').replaceWith(recu.closest('.card'));
  document.querySelector('.card .error')?.scrollIntoView({ block: 'center' });
  return true;
}

async function envoyer(form) {
  const corps = new URLSearchParams(new FormData(form));
  activerBoutons(form, false);
  montrerEchec(form, null);

  let reponse;
  let texte;
  try {
    reponse = await fetch(form.action, {
      method: 'POST',
      body: corps,
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      signal: AbortSignal.timeout(DELAI_MAX),
    });
    texte = await reponse.text();
  } catch {
    // Pas de réponse : on ne sait pas si le serveur a enregistré.
    // Réessayer est sans risque, la même cle_envoi est renvoyée.
    activerBoutons(form, true);
    montrerEchec(form, 'reseau');
    return;
  }

  if (reponse.ok && (reponse.headers.get('Content-Type') ?? '').includes('application/json')) {
    window.location.assign(JSON.parse(texte).redirection);
    return;
  }

  if (afficherErreurs(form, texte)) return;

  activerBoutons(form, true);
  montrerEchec(form, 'serveur');
}

window.addEventListener('online', majBandeau);
window.addEventListener('offline', majBandeau);
majBandeau();

// Phase de capture : avant lightqi.js, qui ignore un envoi déjà annulé (et ne désactive donc pas les boutons)
document.addEventListener('submit', (event) => {
  const form = event.target;
  if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-envoi-reseau')) return;
  event.preventDefault();
  envoyer(form);
}, true);

// Page remise telle quelle par le bouton Précédent : la recharger pour avoir une nouvelle cle_envoi
window.addEventListener('pageshow', (event) => {
  if (event.persisted && document.querySelector('form[data-envoi-reseau]')) window.location.reload();
});
