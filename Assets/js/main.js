/**
 * Gestion des likes en AJAX pour un poème
 * @param {number} id - L'ID du poème
 * @param {HTMLElement} btnElement - Le bouton cliqué dans le DOM
 */
function likePoeme(id, btnElement) {
    // Préparation des données du formulaire
    const formData = new FormData();
    formData.append('id', id);

    // Envoi de la requête à l'API PHP
    fetch('api/like.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Mise à jour du compteur dans l'élément span
            const countSpan = btnElement.querySelector('.like-count');
            if (countSpan) {
                countSpan.textContent = data.likes;
            }

            // Animation et changement de style visuel du bouton
            btnElement.classList.remove('text-slate-500', 'bg-slate-50');
            btnElement.classList.add('text-rose-500', 'bg-rose-50', 'scale-105');
            
            // Revenir à la taille normale après une courte animation
            setTimeout(() => {
                btnElement.classList.remove('scale-105');
            }, 150);
        } else {
            console.error('Erreur :', data.message);
        }
    })
    .catch(error => {
        console.error('Erreur lors de la requête de like :', error);
    });
}