// Funciones para gestionar cookies de sesión

// Función para establecer una cookie
function setCookie(name, value, days) {
    let expires = "";
    if (days) {
        const date = new Date();
        date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
        expires = "; expires=" + date.toUTCString();
    }
    document.cookie = name + "=" + (value || "") + expires + "; path=/";
}

// Función para obtener una cookie
function getCookie(name) {
    const nameEQ = name + "=";
    const ca = document.cookie.split(';');
    for (let i = 0; i < ca.length; i++) {
        let c = ca[i];
        while (c.charAt(0) === ' ') c = c.substring(1, c.length);
        if (c.indexOf(nameEQ) === 0) return c.substring(nameEQ.length, c.length);
    }
    return null;
}

// Función para eliminar una cookie
function eraseCookie(name) {
    document.cookie = name + '=; Max-Age=-99999999; path=/';
}

// Función para verificar si el usuario está logueado
function isLoggedIn() {
    return getCookie('user_logged_in') === 'true';
}

// Función para obtener el nombre de usuario
function getUsername() {
    return getCookie('username');
}

// Función para obtener el rol del usuario
function getUserRole() {
    return getCookie('user_role');
}

// Función para establecer la sesión del usuario
function setUserSession(username, role) {
    setCookie('user_logged_in', 'true', 7); // Cookie válida por 7 días
    setCookie('username', username, 7);
    setCookie('user_role', role, 7);
}

// Función para cerrar la sesión del usuario
function logoutUser() {
    eraseCookie('user_logged_in');
    eraseCookie('username');
    eraseCookie('user_role');
    
    // Determinar la ruta base según la ubicación actual
    let basePath = '';
    const currentPath = window.location.pathname;
    
    if (currentPath.includes('/view/admin/') || currentPath.includes('/view/auth/') || currentPath.includes('/view/client/')) {
        basePath = '../../';
    } else if (currentPath.includes('/view/')) {
        basePath = '../';
    } else {
        basePath = './';
    }
    
    window.location.href = basePath + 'index.html'; // Redirigir a la página principal
}