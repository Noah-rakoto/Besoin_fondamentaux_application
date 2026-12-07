/* =========================================================
   Lightqi UI — module JS (ES module, sans dépendance)
   Comportements du style éditorial :
   - Confirmation : <form data-confirm="Supprimer ?"> demande avant l'envoi,
                    puis désactive ses boutons (pas de double envoi)
   - Filtres      : <form data-auto-submit> s'envoie dès qu'un champ change
   - Messages     : .message__fermer retire son .message
   Tout s'active à l'import. Pour choisir : importe les fonctions
   et ajoute data-lq-manual sur <html>.
   ========================================================= */

const hasDOM = typeof document !== 'undefined';
const started = new Set();

/** Demande confirmation (data-confirm) puis désactive les boutons du formulaire envoyé. */
export function initConfirmation() {
  if (!hasDOM || started.has('confirmation')) return;
  started.add('confirmation');
  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;

    // Envoi déjà annulé ailleurs : ni confirmation ni boutons désactivés
    if (event.defaultPrevented) return;

    const message = form.dataset.confirm;
    if (message && !confirm(message)) {
      event.preventDefault();
      return;
    }

    // Après l'envoi (setTimeout : sinon le bouton cliqué ne serait pas envoyé)
    setTimeout(() => {
      form.querySelectorAll('button[type="submit"], button:not([type])')
        .forEach((bouton) => { bouton.disabled = true; });
    }, 0);
  });
}

/** <form data-auto-submit> : envoi dès qu'un <select> ou <input> change (filtres, tri). */
export function initFiltres() {
  if (!hasDOM || started.has('filtres')) return;
  started.add('filtres');
  document.addEventListener('change', (event) => {
    const champ = event.target;
    if (!(champ instanceof HTMLInputElement || champ instanceof HTMLSelectElement)) return;
    const form = champ.form;
    if (form && form.hasAttribute('data-auto-submit')) form.requestSubmit();
  });
}

/** Bouton .message__fermer : retire le .message qui le contient. */
export function initMessages() {
  if (!hasDOM || started.has('messages')) return;
  started.add('messages');
  document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;
    event.target.closest('.message__fermer')?.closest('.message')?.remove();
  });
}

/** Active tout. Sans effet si déjà fait. */
export function initLightqi() {
  initConfirmation();
  initFiltres();
  initMessages();
}

if (hasDOM && !document.documentElement.hasAttribute('data-lq-manual')) initLightqi();
