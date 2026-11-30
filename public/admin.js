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
