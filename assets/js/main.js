// assets/js/main.js

document.addEventListener("DOMContentLoaded", function() {
    // Validación del formulario de login
    const loginForm = document.getElementById('loginForm');
    
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            const pass = document.getElementById('password').value;
            
            if (!email || !pass) {
                e.preventDefault(); // Detiene el envío
                alert('Por favor completa todos los campos.');
            }
        });
    }
});