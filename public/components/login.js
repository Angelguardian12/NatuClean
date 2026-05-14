document.addEventListener('DOMContentLoaded', function() {
            const loginForm = document.getElementById('login-form');
            const alertSuccess = document.getElementById('alert-success');
            const alertDanger = document.getElementById('alert-danger');
            
            loginForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Ocultar alertas previas
                alertSuccess.style.display = 'none';
                alertDanger.style.display = 'none';
                
                // Obtener datos del formulario
                const formData = new FormData(loginForm);
                
                // Enviar petición al servidor
                fetch('../../controller/c_usuarios.php?action=login', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Mostrar mensaje de éxito
                        alertSuccess.textContent = data.success;
                        alertSuccess.style.display = 'block';
                        
                        // Redireccionar después de 1 segundo
                        setTimeout(function() {
                            window.location.href = data.redirect || '../../index.html';
                        }, 1000);
                    } else if (data.error) {
                        // Mostrar mensaje de error
                        alertDanger.textContent = data.error;
                        alertDanger.style.display = 'block';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alertDanger.textContent = 'Error al procesar la solicitud. Inténtelo de nuevo.';
                    alertDanger.style.display = 'block';
                });
            });
        });