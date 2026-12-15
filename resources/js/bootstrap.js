import axios from 'axios';

// Instance partagée par tous les composants (ils importent `axios` depuis le
// package, qui est le même singleton). La configuration est appliquée ici et
// ce fichier est importé par `app.js`.
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Nécessaire pour que le cookie XSRF-TOKEN soit envoyé/reçu et que le jeton
// CSRF soit ajouté automatiquement à chaque requête d'écriture (API incluse).
axios.defaults.withCredentials = true;
axios.defaults.withXSRFToken = true;

axios.interceptors.response.use(
    (response) => response,
    (error) => {
        if (error.response?.status === 401 || error.response?.status === 419) {
            // Session expirée ou jeton CSRF obsolète : retour à la connexion.
            window.location.assign('/login');
        }
        return Promise.reject(error);
    }
);

window.axios = axios;
