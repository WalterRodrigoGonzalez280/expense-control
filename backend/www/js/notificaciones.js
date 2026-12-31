document.addEventListener('DOMContentLoaded', function () {
    const dropdown = document.getElementById('dropdown-alertas');
    const disparadorCampana = document.querySelector('[data-toggle="dropdown-alertas"]')
        || (document.querySelector('.fa-bell') && document.querySelector('.fa-bell').parentElement);
    if (!dropdown || !disparadorCampana) return;

    const badge = document.createElement('span');
    badge.classList.add('badge-notificacion');
    disparadorCampana.style.position = 'relative';
    disparadorCampana.appendChild(badge);

    const INTERVALO_MS = 15000;
    let ultimoPayload = null;
    let temporizador = null;
    let cargando = false;

    function renderizar(data) {
        dropdown.innerHTML = '';

        if (!data || data.length === 0) {
            dropdown.innerHTML = `<div class="item-dropdown">No hay notificaciones</div>`;
            badge.style.display = 'none';
            badge.classList.remove('parpadeo');
            return;
        }

        const noLeidas = data.filter(n => n.estado_id === 1).length;

        if (noLeidas > 0) {
            badge.textContent = noLeidas;
            badge.style.display = 'inline-block';
            badge.classList.remove('parpadeo');
            void badge.offsetWidth; // fuerza reflow
            badge.classList.add('parpadeo');
        } else {
            badge.textContent = '';
            badge.style.display = 'none';
            badge.classList.remove('parpadeo');
        }

        data.forEach(notificacion => {
            const item = document.createElement('a');
            item.href = "#";
            item.classList.add('item-dropdown');
            item.dataset.id = notificacion.id_notificacion;

            if (notificacion.estado_id === 1) {
                item.classList.add('no-leida');
            }

            const fecha = new Date(notificacion.fecha_creacion);
            const fechaFormateada = fecha.toLocaleString('es-AR', {
                day: '2-digit',
                month: '2-digit',
                hour: '2-digit',
                minute: '2-digit'
            });

            item.innerHTML = `
                <div><strong>${notificacion.tipo}</strong></div>
                <div>${notificacion.mensaje}</div>
                <small>${fechaFormateada}</small>
            `;

            item.addEventListener('click', async () => {
                await marcarLeida(notificacion.id_notificacion);
                item.classList.remove('no-leida');
                cargarNotificaciones();
            });

            dropdown.appendChild(item);
        });
    }

    async function cargarNotificaciones() {
        if (cargando) return;
        cargando = true;
        try {
            const response = await fetch('../notificaciones/obtener_notificaciones.php');
            if (!response.ok) return;
            const data = await response.json();

            // Evita reconstruir el DOM si nada cambió.
            const payload = JSON.stringify(data);
            if (payload === ultimoPayload) return;
            ultimoPayload = payload;

            renderizar(data);
        } catch (err) {
            console.error('Error al cargar notificaciones:', err);
        } finally {
            cargando = false;
        }
    }

    async function marcarLeida(id) {
        await fetch('../notificaciones/marcar_leida.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + encodeURIComponent(id)
        });
    }

    function iniciarPolling() {
        if (temporizador !== null) return;
        cargarNotificaciones();
        temporizador = setInterval(cargarNotificaciones, INTERVALO_MS);
    }

    function detenerPolling() {
        if (temporizador === null) return;
        clearInterval(temporizador);
        temporizador = null;
    }

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            detenerPolling();
        } else {
            iniciarPolling();
        }
    });

    if (!document.hidden) {
        iniciarPolling();
    }
});
