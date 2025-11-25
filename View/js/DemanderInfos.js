const btnDemanderInfos = document.querySelector('.btn-info');

btnDemanderInfos.addEventListener('click', function(event) {
    event.preventDefault();
    document.getElementById('zoneInfos').style.display = 'block';
    btnDemanderInfos.style.display = 'none';
});