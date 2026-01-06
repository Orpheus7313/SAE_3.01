const form = document.getElementById('uploadForm');
const popup = document.getElementById('flash-popup');

form.addEventListener('submit', function(e){
    e.preventDefault();

    const formData = new FormData(form);

    fetch(form.action, {
        method: 'POST',
        body: formData
    })

        .then(async res => {
            const text = await res.text();
            try {
                return JSON.parse(text);
            } catch (e) {
                throw new Error("Réponse invalide du serveur : " + text);
            }
        })

        .then(data => {
            showPopup(data.messages.join('\n'), !data.success);

            if(data.success){
                setTimeout(() => {
                    window.location.href = 'depotSec.php';
                }, 5000);
            }
        })
        .catch(err => {
            showPopup("Erreur serveur : " + err.message, true);
        });
});

function showPopup(message, isError=false){
    popup.textContent = message;
    popup.style.background = isError ? '#f44336' : '#4CAF50';
    popup.style.opacity = 1;
    popup.style.display = 'block';

    setTimeout(() => {
        let fadeEffect = setInterval(() => {
            if (!popup.style.opacity) popup.style.opacity = 1;
            if (popup.style.opacity > 0) {
                popup.style.opacity -= 0.05;
            } else {
                clearInterval(fadeEffect);
                popup.style.display = 'none';
            }
        }, 50);
    }, 4500);
}
