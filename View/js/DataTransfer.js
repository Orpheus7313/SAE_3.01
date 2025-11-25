const input = document.getElementById("file-upload-sec");
const fileListContainer = document.getElementById("file-list-sec");

let filesArray = [];

input.addEventListener("change", (e) => {
    // Ajouter les nouveaux fichiers à la liste
    for (let file of e.target.files) {
    filesArray.push(file);
}
    renderFileList();
});

function renderFileList() {
    fileListContainer.innerHTML = "";

    if (filesArray.length === 0) {
    fileListContainer.innerHTML = "<p>Aucun fichier sélectionné</p>";
    return;
}
    filesArray.forEach((file, index) => {
    const wrapper = document.createElement("div");
    wrapper.classList.add("file-item");

    wrapper.innerHTML = `
                <span>${file.name}</span>
                <button type="button" class="btn-remove" data-index="${index}">Supprimer</button>
            `;

    fileListContainer.appendChild(wrapper);
});

    // Ajouter l'action suppression
    document.querySelectorAll(".btn-remove").forEach(btn => {
    btn.addEventListener("click", (e) => {
    const index = e.target.dataset.index;
    filesArray.splice(index, 1);
    updateInputFiles();
    renderFileList();
});
});

    updateInputFiles();
}

    function updateInputFiles() {
    const dataTransfer = new DataTransfer();
    filesArray.forEach(file => dataTransfer.items.add(file));
    input.files = dataTransfer.files;
}

