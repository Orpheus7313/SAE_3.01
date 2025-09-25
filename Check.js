function validateForm() {
    let valid = true;

    const name = document.getElementById("name").value.trim();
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

    return valid;
}