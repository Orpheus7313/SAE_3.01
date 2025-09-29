function validateForm() {
    let valid = true;

    const name = document.getElementById("name").value.trim();
    const dateDebutStr = document.getElementById("date_debut").value;
    const dateFinStr = document.getElementById("date_Fin").value;
    const surname = document.getElementById("surname").value.trim();
    const nameRegex = /^[a-zA-ZÀ-ÿ\- ]+$/;

    // Validation du nom
    if (!name) {
        document.getElementById("nameError").textContent = "Vous devez saisir un nom.";
        valid = false;
    } else if (!nameRegex.test(name)) {
        document.getElementById("nameError").textContent = "Nom saisi invalide.";
        valid = false;
    } else {
        document.getElementById("nameError").textContent = "";
    }

    // Validation du prénom
    if (!surname) {
        document.getElementById("surnameError").textContent = "Vous devez saisir un prénom.";
        valid = false;
    } else if (!nameRegex.test(surname)) {
        document.getElementById("surnameError").textContent = "Prénom saisi invalide.";
        valid = false;
    } else {
        document.getElementById("surnameError").textContent = "";
    }
    if (!dateDebutStr) {
        document.getElementById("dateError").textContent = "Saisir le début de votre absence";
        valid = false;
    } else if (!dateFinStr) {
        document.getElementById("dateError1").textContent = "Saisir la fin de votre absence";
        valid = false;
    } else {
        const dateDebut = new Date(dateDebutStr);
        const dateFin = new Date(dateFinStr);

        if (dateFin < dateDebut) {
            document.getElementById("dateError").textContent = "La date de fin ne peut pas être antérieure à la date de début";
            valid = false;
        } else {
            document.getElementById("dateError").textContent = "";
            document.getElementById("dateError1").textContent = "";
        }
    }


    return valid;
}