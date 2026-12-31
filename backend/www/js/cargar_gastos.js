 $(document).ready(function() {
    
            $('#categoria').select2({
                placeholder: "Busca y selecciona una categoría",
                allowClear: true,
                width: '100%',
                language: {
                    noResults: function() {
                        return "No se encontraron resultados";
                    },
                    searching: function() {
                        return "Buscando...";
                    }
                }
            });
            
            $('#metodo_pago').select2({
                placeholder: "Busca y selecciona un método de pago",
                allowClear: true,
                width: '100%',
                language: {
                    noResults: function() {
                        return "No se encontraron resultados";
                    },
                    searching: function() {
                        return "Buscando...";
                    }
                }
            });
            
            
        });
        $(document).ready(function () {
  
    $('#monto').on('input', function () {
        let valor = $(this).val();

       
        valor = valor.replace(/[^0-9.]/g, '');

    
        let partes = valor.split('.');
        let parteEntera = partes[0];
        let parteDecimal = partes.length > 1 ? '.' + partes[1].substring(0, 2) : '';

        parteEntera = parteEntera.replace(/\B(?=(\d{3})+(?!\d))/g, ",");

        $(this).val(parteEntera + parteDecimal);
    });
});
$('form').on('submit', function() {
    let monto = $('#monto').val();
    monto = monto.replace(/,/g, '');
    $('#monto').val(monto);
});