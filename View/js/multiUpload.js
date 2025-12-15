let selectedFiles = [];

const fileInput = document.getElementById('file-upload');
const uploadedFilesDiv = document.getElementById('uploaded-files');
const form = document.getElementById('absence-form');
const uploadBtn = document.querySelector('.file-upload-btn');

// Ouvre le sélecteur de fichier à chaque clic sur le bouton
uploadBtn.addEventListener('click', function(e) {
    e.preventDefault();
    if (selectedFiles.length >= 3) {
        alert('Vous ne pouvez ajouter que 3 fichiers maximum.');
        return;
    }
    fileInput.value = '';
    fileInput.click();
});

// Ajoute le fichier sélectionné à la liste
fileInput.addEventListener('change', function() {
    if (!fileInput.files.length) return;
    if (selectedFiles.length >= 3) return;

    const file = fileInput.files[0];
    // Vérifie doublon (nom + taille)
    if (selectedFiles.some(f => f.name === file.name && f.size === file.size)) {
        alert('Ce fichier a déjà été ajouté.');
        // clear the actual file input so the same file can be re-selected later
        fileInput.value = '';
        return;
    }
    selectedFiles.push(file);
    fileInput.value = '';
    updateFileList();
    if (selectedFiles.length >= 3) {
        uploadBtn.classList.add('disabled');
    }
});

// Affiche la liste et gère la suppression
function updateFileList() {
    uploadedFilesDiv.innerHTML = '';
    if (selectedFiles.length === 0) {
        uploadBtn.classList.remove('disabled');
        return;
    }
    const ul = document.createElement('ul');
    selectedFiles.forEach((file, idx) => {
        const li = document.createElement('li');
        li.textContent = file.name + ' (' + Math.round(file.size / 1024) + ' KB) ';
        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.textContent = 'Supprimer';
        removeBtn.className = 'remove-file-btn';
        // remove by identity (name + size) to avoid index capture issues
        removeBtn.onclick = function() {
            selectedFiles = selectedFiles.filter(f2 => !(f2.name === file.name && f2.size === file.size));
            updateFileList();
        };
        li.appendChild(removeBtn);
        ul.appendChild(li);
    });
    uploadedFilesDiv.appendChild(ul);
    if (selectedFiles.length < 3) {
        uploadBtn.classList.remove('disabled');
    }
}

// Avant submit, crée dynamiquement un input file multiple avec tous les fichiers
form.addEventListener('submit', function() {
    // Supprime l'ancien input file[] s'il existe
    const oldInput = document.getElementById('dynamic-file-upload');
    if (oldInput) oldInput.remove();

    // Ensure the original hidden input is not submitted (avoid double upload)
    // We temporarily remove its name so the browser won't include it in the form data.
    const originalName = fileInput.getAttribute('name');
    fileInput.removeAttribute('name');

    // Si des fichiers ont été sélectionnés, crée un input dynamique contenant ces fichiers
    if (selectedFiles.length > 0) {
        // Crée un DataTransfer pour simuler un input file multiple
        const dt = new DataTransfer();
        selectedFiles.forEach(f => dt.items.add(f));
        const input = document.createElement('input');
        input.type = 'file';
        input.name = 'file-upload[]';
        input.id = 'dynamic-file-upload';
        input.multiple = true;
        input.style.display = 'none';
        input.files = dt.files;
        form.appendChild(input);
    }

    if (originalName !== null) {
        setTimeout(() => {
            try {
                fileInput.setAttribute('name', originalName);
            } catch (e) {}
        }, 0);
    }
    // Si aucun fichier sélectionné, on laisse le formulaire se soumettre sans champ file
});

// Reset du formulaire (à appeler dans le HTML sur le bouton Annuler)
function resetForm() {
    form.reset();
    selectedFiles = [];
    fileInput.value = '';
    updateFileList();
}
