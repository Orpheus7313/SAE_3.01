    (function () {
    const sel = document.getElementById('idAbsence'); // ton <select id="idAbsence">
    const startInput = document.getElementById('start-date'); // input datetime-local
    const hiddenId = document.getElementById('selected-absence-id'); // optionnel, hidden pour soumission

    if (!sel || !startInput) return;

    function applySelection() {
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) {
    // aucune sélection
    startInput.value = '';
    startInput.removeAttribute('readonly'); // ou enable si tu verrouillais
    if (hiddenId) hiddenId.value = '';
    return;
}
    const id = opt.value;
    const dataStart = opt.getAttribute('data-start') || '';
    if (dataStart) {
    startInput.value = dataStart;
    startInput.setAttribute('readonly', 'readonly'); // si tu veux empêcher modification
} else {
    startInput.value = '';
    startInput.removeAttribute('readonly');
}
    if (hiddenId) hiddenId.value = id;
    // id récupéré dans la variable suivante si besoin pour autre traitement :
    // console.log('Absence sélectionnée id=', id);
}

    sel.addEventListener('change', applySelection);

    // appliquer au chargement si une option est déjà sélectionnée
    document.addEventListener('DOMContentLoaded', applySelection);
})();