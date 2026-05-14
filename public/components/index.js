document.addEventListener('DOMContentLoaded', function() {
            // Verificar si el usuario está logueado
            function verificarSesion() {
                fetch('controller/c_usuarios.php?action=check_session')
                .then(response => response.json())
                .then(data => {
                    if (data.logged_in) {
                        // Actualizar botones de autenticación
                        const authButtons = document.getElementById('auth-buttons');
                        const nombreCompleto = `${data.nombre} ${data.apellido}`;
                        authButtons.innerHTML = `
                            <span class="user-welcome">Hola, ${nombreCompleto}</span>
                            <a href="view/v_perfil.html" class="btn-profile">Mi Perfil</a>
                            <a href="#" id="btn-logout" class="btn-logout">Cerrar Sesión</a>
                        `;
                        // Agregar evento para cerrar sesión
                        document.getElementById('btn-logout').addEventListener('click', function(e) {
                            e.preventDefault();
                            cerrarSesion();
                        });
                    }
                })
                .catch(error => console.error('Error al verificar sesión:', error));
            }
            // Cerrar sesión
            function cerrarSesion() {
                fetch('controller/c_usuarios.php?action=logout')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.reload();
                    }
                })
                .catch(error => console.error('Error al cerrar sesión:', error));
            }
            
            // Cargar productos destacados
            function cargarProductosDestacados() {
                const productsContainer = document.getElementById('featured-products');
                
                fetch('controller/c_productos.php?action=obtener_activos')
                .then(response => response.json())
                .then(data => {
                    // Mostrar solo los primeros 4 productos
                    const productosDestacados = data.slice(0, 4);
                    
                    if (productosDestacados.length === 0) {
                        productsContainer.innerHTML = '<p style="text-align: center; grid-column: 1/-1;">No hay productos disponibles en este momento.</p>';
                        return;
                    }
                    
                    productsContainer.innerHTML = '';
                    
                    productosDestacados.forEach(producto => {
                        const productCard = document.createElement('div');
                        productCard.className = 'product-card';
                        
                        // Determinar la imagen a mostrar
                        const imagenSrc = producto.imagen ? `public/img/productos/${producto.imagen}` : 'public/img/producto-default.jpg';
                        
                        productCard.innerHTML = `
                            <div class="product-image">
                                <img src="${imagenSrc}" alt="${producto.nombre}">
                            </div>
                            <div class="product-info">
                                <div class="product-category">${producto.categoria_nombre}</div>
                                <h3 class="product-title">${producto.nombre}</h3>
                                <div class="product-price">$${parseFloat(producto.precio).toFixed(2)}</div>
                                <a href="view/client/v_catalogo.html?producto=${producto.id}" class="btn-secondary">Ver Detalles</a>
                            </div>
                        `;
                        
                        productsContainer.appendChild(productCard);
                    });
                })
                .catch(error => {
                    console.error('Error al cargar productos destacados:', error);
                    productsContainer.innerHTML = '<p style="text-align: center; grid-column: 1/-1;">Error al cargar productos. Inténtelo de nuevo más tarde.</p>';
                });
            }
            
            // Inicializar funciones
            verificarSesion();
            cargarProductosDestacados();
                       
            // Navegación suave al hacer clic en los enlaces del menú
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    const targetId = this.getAttribute('href');
                    if (targetId === '#') return;
                    
                    const targetElement = document.querySelector(targetId);
                    if (targetElement) {
                        e.preventDefault();
                        window.scrollTo({
                            top: targetElement.offsetTop - 80,
                            behavior: 'smooth'
                        });
                    }
                });
            });
        });