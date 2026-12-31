document.addEventListener('DOMContentLoaded', function() {

    const barraLateral = document.getElementById('barraLateral');
    const contenedorContenido = document.getElementById('contenedorContenido');

    document.querySelectorAll('.enlace-colapsable').forEach(function(link) {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const targetId = this.getAttribute('data-target');
            const submenu = document.getElementById(targetId);

            if (submenu) {
                submenu.classList.toggle('mostrar');
                this.classList.toggle('expandido');
            }
        });
    });

    document.querySelectorAll('[data-toggle]').forEach(function(trigger) {
        trigger.addEventListener('click', function(e) {
            e.preventDefault();
            const targetId = this.getAttribute('data-toggle');
            const dropdown = document.getElementById(targetId);

            document.querySelectorAll('.dropdown.mostrar').forEach(function(openDropdown) {
                if (openDropdown !== dropdown?.parentElement) {
                    openDropdown.classList.remove('mostrar');
                }
            });
            if (dropdown) {
                dropdown.parentElement.classList.toggle('mostrar');
            }
        });
    });

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.dropdown')) {
            document.querySelectorAll('.dropdown.mostrar').forEach(function(dropdown) {
                dropdown.classList.remove('mostrar');
            });
        }
    });
    function manejarResize() {
        if (window.innerWidth <= 768) {
            barraLateral.classList.remove('colapsada');
            contenedorContenido.classList.remove('expandido');
        }
    }

    window.addEventListener('resize', manejarResize);
    manejarResize(); 
});
