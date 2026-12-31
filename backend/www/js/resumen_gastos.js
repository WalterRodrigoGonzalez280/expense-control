$(document).ready(function () {
    let temporizador = null;

    function construirUrl(cambios) {
        const params = new URLSearchParams();
        const search = $('#search').val().trim();
        const category = $('#category').val();
        const dateFrom = $('#date-from').val();
        const dateTo = $('#date-to').val();
        const orden = cambios.orden !== undefined ? cambios.orden : $('#btn-sort').data('order');

        if (search) params.set('search', search);
        if (category) params.set('category', category);
        if (dateFrom) params.set('date-from', dateFrom);
        if (dateTo) params.set('date-to', dateTo);
        if (orden === 'asc') params.set('orden', 'asc');
        if (cambios.pagina && cambios.pagina > 1) params.set('pagina', cambios.pagina);

        const query = params.toString();
        return query ? '?' + query : '?';
    }

    function navegar(cambios) {
        window.location.href = construirUrl(cambios || {});
    }

    function navegarConDebounce() {
        clearTimeout(temporizador);
        temporizador = setTimeout(function () {
            navegar({});
        }, 350);
    }

    $('#search').on('input', navegarConDebounce);
    $('#category, #date-from, #date-to').on('change', function () {
        navegar({});
    });

    $('#btn-pdf').on('click', function (e) {
        e.preventDefault();
        const params = new URLSearchParams();
        if ($('#category').val()) params.set('category', $('#category').val());
        if ($('#date-from').val()) params.set('date-from', $('#date-from').val());
        if ($('#date-to').val()) params.set('date-to', $('#date-to').val());
        if ($('#search').val().trim()) params.set('search', $('#search').val().trim());
        const query = params.toString();
        window.location.href = 'reporte_gastos.php' + (query ? '?' + query : '');
    });

    $('#btn-sort').on('click', function () {
        const ordenActual = $(this).data('order') === 'asc' ? 'asc' : 'desc';
        navegar({ orden: ordenActual === 'desc' ? 'asc' : 'desc' });
    });
});
