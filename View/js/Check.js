function verifierDates() {
    const startEl = document.getElementById('start-date');
    const endEl = document.getElementById('end-date');
    const startVal = startEl ? startEl.value : '';
    const endVal = endEl ? endEl.value : '';

    if (!startVal || !endVal) {
        alert('Veuillez renseigner la date de début et la date de fin.');
        return false;
    }

    const dStart = new Date(startVal);
    const dEnd = new Date(endVal);

    if (isNaN(dStart.getTime()) || isNaN(dEnd.getTime())) {
        alert('Format de date invalide.');
        return false;
    }

    if (dStart > dEnd) {
        alert('La date de fin doit être postérieure ou égale à la date de début.');
        return false;
    }

    return true;
}

// Exemple d'utilisation avant envoi
document.getElementById('absence-form').addEventListener('submit', function (e) {
    if (!verifierDates()) {
        e.preventDefault();
    }
});