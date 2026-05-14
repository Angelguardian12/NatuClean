document.addEventListener('DOMContentLoaded', function() {
    // Determinar la ruta base según la ubicación actual
    let basePath = '';
    const currentPath = window.location.pathname;
    
    if (currentPath.includes('/view/admin/') || currentPath.includes('/view/auth/') || currentPath.includes('/view/client/')) {
        basePath = '../../';
    } else if (currentPath.includes('/view/')) {
        basePath = '../';
    } else {
        // Para el archivo index.html en la raíz
        basePath = './';
    }
    
    // Debug: mostrar información del path
    console.log('Current path:', currentPath);
    console.log('Base path:', basePath);
    
    // Cargar el script de sesión
    const sessionScript = document.createElement('script');
    sessionScript.src = basePath + 'public/components/session.js';
    document.head.appendChild(sessionScript);
    
    // Cargar los estilos del menú de usuario
    const userMenuStyles = document.createElement('link');
    userMenuStyles.rel = 'stylesheet';
    userMenuStyles.href = basePath + 'public/css/user-menu.css';
    document.head.appendChild(userMenuStyles);
    
    // Cargar el header
    fetch(basePath + 'public/components/header.html')
        .then(response => response.text())
        .then(data => {
            // Reemplazar las rutas en el header según la ubicación actual
            let headerContent = data;
            
            if (basePath === '../../' || basePath === '../') {
                // Ajustar enlaces para archivos en subcarpetas
                headerContent = headerContent.replace(/href="index.html"/g, `href="${basePath}index.html"`);
                headerContent = headerContent.replace(/href="view\/auth\/v_login.html"/g, `href="${basePath}view/auth/v_login.html"`);
                headerContent = headerContent.replace(/href="view\/auth\/v_register.html"/g, `href="${basePath}view/auth/v_register.html"`);
            }
            
            document.getElementById('header').innerHTML = headerContent;
            
            // Actualizar el header según el estado de inicio de sesión
            updateHeaderAuth(basePath);
            
            // Verificar si el usuario está logueado después de cargar el header
            if (typeof verificarSesion === 'function') {
                verificarSesion();
            }
        })
        .catch(error => console.error('Error al cargar el header:', error));

    // Cargar el footer
    fetch(basePath + 'public/components/footer.html')
        .then(response => response.text())
        .then(data => {
            // Reemplazar las rutas en el footer según la ubicación actual
            let footerContent = data;
            
            if (basePath === '../../' || basePath === '../') {
                // Ajustar enlaces para archivos en subcarpetas
                footerContent = footerContent.replace(/href="index.html"/g, `href="${basePath}index.html"`)
                                           .replace(/href="view\//g, `href="${basePath}view/`);
            }
            
            document.getElementById('footer').innerHTML = footerContent;
        })
        .catch(error => console.error('Error al cargar el footer:', error));
        
    // Función para actualizar el header según el estado de inicio de sesión
    function updateHeaderAuth(basePath) {
        // Esperar a que el script de sesión se cargue completamente
        setTimeout(() => {
            if (typeof isLoggedIn === 'function') {
                const authButtons = document.getElementById('auth-buttons');
                if (authButtons) {
                    if (isLoggedIn()) {
                        const username = getUsername();
                        const firstname = username.split(' ')[0].replace('%20',' ');
                        const userRole = getUserRole();
                        
                        let authContent = `
                            <div class="user-menu">
                                <div class="user-menu-trigger">
                                    <span class="username">${firstname}</span>
                                    <i class="user-icon">👤</i>
                                </div>
                                <div class="user-dropdown">
                                    <a href="${basePath}view/client/v_perfil.html" class="dropdown-item">Mi Perfil</a>
                                    <a href="${basePath}view/client/v_carrito.html" class="dropdown-item">Mi Carrito</a>`;
                        
                        // Agregar enlace al dashboard si es administrador
                        if (userRole === 'admin') {
                            authContent += `
                                    <a href="${basePath}view/admin/v_dashboard_completo.html" class="dropdown-item">Dashboard Admin</a>`;
                        }
                        
                        authContent += `
                                    <a href="#" id="btn-logout" class="dropdown-item">Cerrar Sesión</a>
                                </div>
                            </div>
                        `;
                        
                        authButtons.innerHTML = authContent;
                        
                        // Agregar evento para mostrar/ocultar el menú desplegable
                        const userMenuTrigger = document.querySelector('.user-menu-trigger');
                        const userDropdown = document.querySelector('.user-dropdown');
                        
                        if (userMenuTrigger && userDropdown) {
                            userMenuTrigger.addEventListener('click', function(e) {
                                e.stopPropagation();
                                userDropdown.classList.toggle('show');
                            });
                            
                            // Cerrar el menú al hacer clic fuera de él
                            document.addEventListener('click', function() {
                                userDropdown.classList.remove('show');
                            });
                        }
                        
                        // Agregar evento para cerrar sesión
                        const btnLogout = document.getElementById('btn-logout');
                        if (btnLogout) {
                            btnLogout.addEventListener('click', function(e) {
                                e.preventDefault();
                                logoutUser();
                            });
                        }
                        
                        // Asegurar que el enlace del carrito funcione correctamente
                        const cartLinks = document.querySelectorAll('.dropdown-item[href*="v_carrito.html"]');
                        cartLinks.forEach(link => {
                            link.addEventListener('click', function(e) {
                                // Permitir navegación normal, no prevenir default
                                console.log('Navegando al carrito:', this.href);
                            });
                        });
                    }
                }
            }
        }, 100); // Pequeño retraso para asegurar que el script de sesión esté cargado
    }
});