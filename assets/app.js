import './styles/app.css';

// Menus déroulants : un seul ouvert à la fois, fermeture au clic extérieur et sur Échap
const navDropdowns = document.querySelectorAll('.nav-dropdown');
navDropdowns.forEach((dropdown) => {
    dropdown.addEventListener('toggle', () => {
        if (dropdown.open) {
            navDropdowns.forEach((autre) => { if (autre !== dropdown) autre.open = false; });
        }
    });
});
document.addEventListener('click', (event) => {
    if (!event.target.closest('.nav-dropdown')) {
        navDropdowns.forEach((dropdown) => { dropdown.open = false; });
    }
});
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        navDropdowns.forEach((dropdown) => { dropdown.open = false; });
    }
});

// Champ mot de passe : œil afficher/masquer
document.querySelectorAll('[data-pwd-eye]').forEach((bouton) => {
    bouton.addEventListener('click', () => {
        const input = bouton.closest('.pwd-field')?.querySelector('input');
        if (!input) return;
        const visible = input.type === 'text';
        input.type = visible ? 'password' : 'text';
        bouton.setAttribute('aria-label', visible ? 'Afficher le mot de passe' : 'Masquer le mot de passe');
        bouton.setAttribute('aria-pressed', String(!visible));
    });
});

// Fiche boîte : la sélection d'un lot pré-remplit emprunteur / entreprise /
// e-mail / retour prévu depuis les données du lot.
document.querySelectorAll('[data-lot-choose]').forEach((select) => {
    select.addEventListener('change', () => {
        const option = select.selectedOptions[0];
        const form = select.closest('form');
        if (!option || !form) return;
        for (const champ of ['emprunteur', 'entreprise', 'emprunteur_email', 'date_retour_prevue']) {
            const input = form.querySelector(`#${champ}`);
            if (input) input.value = option.dataset[champ] ?? '';
        }
    });
});

// Formulaire de lot : l'entreprise choisie alimente la liste de ses
// responsables connus, complétée par les comptes responsables. Un
// compte lié rend nom et e-mail non modifiables ; la saisie manuelle
// sert à créer un responsable, qui rejoindra la liste de la société.
const lotForm = document.querySelector('[data-lot-form]');
if (lotForm) {
    const data = JSON.parse(document.getElementById('responsables-data').textContent);
    const courant = JSON.parse(document.getElementById('responsable-courant').textContent);
    const entrepriseSelect = lotForm.querySelector('#entreprise_select');
    const entreprise = lotForm.querySelector('#entreprise');
    const select = lotForm.querySelector('#responsable_select');
    const compteInput = lotForm.querySelector('#responsable_compte');
    const nom = lotForm.querySelector('#responsable_nom');
    const email = lotForm.querySelector('#responsable_email');

    const norm = (s) => (s ?? '').trim().toUpperCase();
    const label = (r) => `${r.nom ?? r.email}${r.nom ? ' — ' + r.email : ''}${r.compte ? ' (compte)' : ''}`;
    const option = (r, value) => {
        const o = new Option(r === null ? value : label(r), r === null ? '' : value);
        if (r) {
            o.dataset.nom = r.nom ?? '';
            o.dataset.email = r.email ?? '';
            o.dataset.compte = r.compte ?? r.id ?? '';
        }
        return o;
    };

    const remplir = () => {
        const cle = norm(entreprise.value);
        const contacts = data.parEntreprise[cle] ?? [];
        const emails = new Set(contacts.map((c) => c.email.toLowerCase()));
        select.innerHTML = '';
        select.append(option(null, 'Nouveau responsable…'));
        if (contacts.length) {
            const g = document.createElement('optgroup');
            g.label = `Responsables ${cle}`;
            contacts.forEach((c) => g.append(option(c, `c:${c.email}`)));
            select.append(g);
        }
        const autres = data.comptes.filter((u) => !emails.has(u.email.toLowerCase()));
        if (autres.length) {
            const g = document.createElement('optgroup');
            g.label = 'Autres comptes responsables';
            autres.forEach((u) => g.append(option(u, `u:${u.id}`)));
            select.append(g);
        }
    };

    const appliquer = () => {
        const o = select.selectedOptions[0];
        nom.readOnly = email.readOnly = false;
        compteInput.value = '';
        if (o && o.value !== '') {
            nom.value = o.dataset.nom ?? '';
            email.value = o.dataset.email ?? '';
            if (o.dataset.compte) {
                compteInput.value = o.dataset.compte;
                nom.readOnly = email.readOnly = true;
            }
        } else {
            nom.value = '';
            email.value = '';
        }
    };

    select.addEventListener('change', appliquer);

    // « Nouvelle société… » bascule entre la liste et la saisie libre ;
    // le champ texte porte toujours la valeur transmise au serveur.
    entrepriseSelect.addEventListener('change', () => {
        const nouvelle = entrepriseSelect.value === '__nouvelle__';
        entreprise.hidden = !nouvelle;
        if (nouvelle) {
            entreprise.value = '';
            entreprise.focus();
        } else {
            entreprise.value = entrepriseSelect.value;
        }
        remplir();
        select.value = '';
        appliquer();
    });
    entreprise.addEventListener('input', () => {
        remplir();
        select.value = '';
        appliquer();
    });

    remplir();
    // Édition : présélectionne le responsable courant par compte ou par e-mail.
    const trouve = [...select.options].find((o) =>
        (courant.compte && o.dataset.compte === String(courant.compte))
        || (courant.email && o.dataset.email?.toLowerCase() === courant.email.toLowerCase()));
    if (trouve) {
        select.value = trouve.value;
        if (trouve.dataset.compte) {
            nom.readOnly = email.readOnly = true;
        }
    }
}

document.addEventListener('change', () => {
    document.querySelectorAll('[data-selection]').forEach((counter) => {
        const count = document.querySelectorAll(`input[name="${counter.dataset.selection}"]:checked`).length;
        counter.textContent = `${count} ligne(s) cochée(s)`;
    });
});

// Zone de dépôt de fichiers
document.querySelectorAll('[data-depot]').forEach((zone) => {
    const input = zone.querySelector('input[type=file]');
    const liste = zone.querySelector('[data-depot-liste]');
    const afficher = () => { liste.textContent = [...input.files].map((f) => f.name).join(', '); };
    input.addEventListener('change', afficher);
    ['dragover', 'dragleave', 'drop'].forEach((type) => zone.addEventListener(type, (event) => {
        event.preventDefault();
        zone.classList.toggle('depot-actif', type === 'dragover');
        if (type === 'drop') {
            input.files = event.dataTransfer.files;
            afficher();
        }
    }));
});

// Traitements longs : overlay trisecteur et blocage du double envoi.
// L'événement submit ne part qu'après validation native : pas d'overlay
// bloqué sur un formulaire invalide.
const loader = document.querySelector('[data-loader]');
document.addEventListener('submit', (event) => {
    const message = event.target.dataset.attente;
    if (!message || !event.submitter) return;
    if (loader) {
        loader.querySelector('[data-loader-message]').textContent = message;
        loader.hidden = false;
        requestAnimationFrame(() => loader.classList.add('visible'));
    }
    const bouton = event.submitter;
    setTimeout(() => {
        event.target.querySelectorAll('button[type=submit]').forEach((b) => { b.disabled = true; });
        bouton.textContent = message;
    });
});
