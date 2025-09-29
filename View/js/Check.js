
document.getElementById('absence-form').addEventListener('submit', function(e) {
    e.preventDefault();

    // Basic validation
    const startDate = document.getElementById('start-date').value;
    const endDate = document.getElementById('end-date').value;
    const motif = document.getElementById('motif').value;

    if (!startDate || !endDate || !motif) {
        alert('Veuillez remplir tous les champs obligatoires.');
        return;
    }

    if (new Date(startDate) > new Date(endDate)) {
        alert('La date de fin doit être postérieure à la date de début.');
        return;
    }

    alert('Votre justificatif d\'absence a été envoyé avec succès !');

    // Redirect to history page
    setTimeout(() => {
        window.location.href = '../php/accueil.php';
    }, 1000);
});
function resetForm() {
    if (confirm('Êtes-vous sûr de vouloir annuler ? Toutes les données saisies seront perdues.')) {
        document.getElementById('absence-form').reset();
        document.getElementById('uploaded-files').textContent = 'Pièces ajoutées : .....pdf';
    }
}