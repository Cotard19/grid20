const themeButton = document.querySelector('.theme-button');
const savedTheme = localStorage.getItem('grid20-theme');

if (savedTheme === 'light') {
    document.body.classList.add('light');
}

if (themeButton) {
    themeButton.addEventListener('click', () => {
        document.body.classList.toggle('light');
        const theme = document.body.classList.contains('light') ? 'light' : 'dark';
        localStorage.setItem('grid20-theme', theme);
    });
}

const dialog = document.querySelector('#pilot-dialog');
const pilotForm = document.querySelector('#pilot-form');

if (dialog && pilotForm) {
    const addButton = document.querySelector('#open-add-dialog');
    const closeButton = document.querySelector('#close-dialog');
    const cancelButton = document.querySelector('#cancel-dialog');
    const dialogTitle = document.querySelector('#dialog-title');
    const pilotId = document.querySelector('#pilot-id');
    const pilotName = document.querySelector('#pilot-name');
    const pilotTeam = document.querySelector('#pilot-team');
    const pilotNumber = document.querySelector('#pilot-number');
    const pilotCountry = document.querySelector('#pilot-country');

    addButton.addEventListener('click', () => {
        pilotForm.reset();
        pilotId.value = '';
        dialogTitle.textContent = 'Yeni pilot';
        dialog.showModal();
        pilotName.focus();
    });

    document.querySelectorAll('.edit-button').forEach((button) => {
        button.addEventListener('click', () => {
            pilotId.value = button.dataset.id;
            pilotName.value = button.dataset.name;
            pilotTeam.value = button.dataset.team;
            pilotNumber.value = button.dataset.number;
            pilotCountry.value = button.dataset.country;
            dialogTitle.textContent = 'Pilot bilgilerini düzenle';
            dialog.showModal();
            pilotName.focus();
        });
    });

    const closeDialog = () => dialog.close();
    closeButton.addEventListener('click', closeDialog);
    cancelButton.addEventListener('click', closeDialog);
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            closeDialog();
        }
    });
}

const searchInput = document.querySelector('#pilot-search');
const pilotRows = document.querySelectorAll('.pilot-row');
const noResults = document.querySelector('#no-results');

if (searchInput && pilotRows.length > 0) {
    searchInput.addEventListener('input', () => {
        const searchText = searchInput.value.trim().toLocaleLowerCase('tr-TR');
        let visibleCount = 0;

        pilotRows.forEach((row) => {
            const matches = row.dataset.search.toLocaleLowerCase('tr-TR').includes(searchText);
            row.hidden = !matches;
            if (matches) {
                visibleCount += 1;
            }
        });

        if (noResults) {
            noResults.hidden = visibleCount !== 0;
        }
    });
}
