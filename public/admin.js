'use strict';

document.querySelectorAll('[data-collection]').forEach(collection => {
    const entries = collection.querySelector('[data-entrees]');
    const prototype = collection.querySelector('template');
    const indices = Array.from(entries.children, entry => Number(entry.dataset.indice));
    let next = Math.max(-1, ...indices) + 1;

    collection.addEventListener('click', event => {
        if (event.target.closest('[data-ajouter]')) {
            entries.insertAdjacentHTML('beforeend', prototype.innerHTML.replaceAll('__name__', String(next++)));
            entries.lastElementChild.querySelector('input, select')?.focus();
        } else if (event.target.closest('[data-retirer]')) {
            event.target.closest('.sous-fiche').remove();
        }
    });
});

const filter = document.querySelector('#filtre');
filter?.addEventListener('input', () => {
    const search = filter.value.trim().toLocaleLowerCase('fr');
    document.querySelectorAll('[data-fiche]').forEach(row => {
        row.hidden = !row.textContent.toLocaleLowerCase('fr').includes(search);
    });
});

const filtreOffres = document.querySelector('#filtre-offres');
if (filtreOffres) {
    const recherche = filtreOffres.querySelector('#recherche-offre');
    const disponibles = filtreOffres.querySelector('#disponibles');
    const resultat = filtreOffres.querySelector('[data-resultat]');
    const offres = document.querySelectorAll('[data-nom-offre]');
    const normaliser = texte => texte.trim().normalize('NFD').replace(/\p{M}/gu, '').toLocaleLowerCase('fr');

    function filtrer() {
        const terme = normaliser(recherche.value);
        let visibles = 0;
        for (const offre of offres) {
            offre.hidden = !normaliser(offre.dataset.nomOffre).includes(terme) || (disponibles?.checked && offre.dataset.disponible !== 'oui');
            if (!offre.hidden) visibles++;
        }
        resultat.textContent = visibles === 0 ? 'Aucune offre ne correspond. Essayez un autre nom ou effacez les filtres.'
            : `${visibles} offre${visibles > 1 ? 's' : ''} sur ${offres.length}`;
    }

    filtreOffres.addEventListener('input', filtrer);
    filtreOffres.querySelector('[data-effacer]').addEventListener('click', () => {
        recherche.value = '';
        if (disponibles) disponibles.checked = false;
        filtrer();
        recherche.focus();
    });
    filtrer();
    filtreOffres.hidden = false;
}
