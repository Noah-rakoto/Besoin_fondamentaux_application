/* =========================================================
   Info-bulle des graphes du tableau de bord (ES module, sans dépendance)
   - Tout élément [data-info-valeur] affiche l'info-bulle au survol ET au focus clavier
   - Valeur en gras d'abord, libellé ensuite
   - Textes insérés avec textContent (jamais innerHTML)
   - Échap ferme l'info-bulle
   Les mêmes valeurs restent lisibles sans survol : étiquettes, axe et « Voir les données ».
   ========================================================= */

const bulle = document.querySelector('.graphe-infobulle');

if (bulle) {
  const valeur = bulle.querySelector('.graphe-infobulle__valeur');
  const libelle = bulle.querySelector('.graphe-infobulle__libelle');
  let cible = null;

  const afficher = (element) => {
    cible = element;
    valeur.textContent = element.dataset.infoValeur || '';
    libelle.textContent = element.dataset.infoLibelle || '';
    bulle.hidden = false;
    element.classList.add('est-actif');
    placer(element);
  };

  const cacher = () => {
    if (cible) cible.classList.remove('est-actif');
    cible = null;
    bulle.hidden = true;
  };

  // Au-dessus de l'élément, centré, sans sortir de l'écran
  const placer = (element) => {
    const zone = element.querySelector('.graphe-colonnes__barre, .graphe-barres__barre') || element;
    const r = zone.getBoundingClientRect();
    const b = bulle.getBoundingClientRect();
    const marge = 8;
    let x = r.left + r.width / 2 - b.width / 2;
    x = Math.max(marge, Math.min(x, window.innerWidth - b.width - marge));
    let y = r.top - b.height - marge;
    if (y < marge) y = r.bottom + marge;
    bulle.style.left = `${x}px`;
    bulle.style.top = `${y}px`;
  };

  const elementInfo = (event) =>
    event.target instanceof Element ? event.target.closest('[data-info-valeur]') : null;

  document.addEventListener('pointerover', (event) => {
    const element = elementInfo(event);
    if (element && element !== cible) afficher(element);
  });

  document.addEventListener('pointerout', (event) => {
    const element = elementInfo(event);
    const vers = event.relatedTarget instanceof Element ? event.relatedTarget.closest('[data-info-valeur]') : null;
    if (element && element === cible && vers !== element && document.activeElement !== element) cacher();
  });

  document.addEventListener('focusin', (event) => {
    const element = elementInfo(event);
    if (element) afficher(element);
  });

  document.addEventListener('focusout', (event) => {
    if (elementInfo(event) === cible) cacher();
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') cacher();
  });

  window.addEventListener('scroll', () => { if (cible) placer(cible); }, { passive: true });
  window.addEventListener('resize', () => { if (cible) placer(cible); });
}
