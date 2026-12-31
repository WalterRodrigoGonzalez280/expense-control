$(document).ready(function() {    
    const tabla = $('#tablaGastos').DataTable({        
        serverSide: true,
        processing: true,
        ajax: {
            url: 'api_gastos.php',
            type: 'POST',
            data: function(d) {
                d.accion = 'listar';
                return d;
            },
            dataSrc: 'data',
            error: function(xhr, error, thrown) {
                console.error('Error al cargar datos:', xhr.responseText);
                alert('Error al cargar los gastos. Verifica la consola para más detalles.');
            }
        },
        columns: [            
            { data: 'categoria' },            
            {                
                data: 'monto',                
                render: function(data) {                    
                    return '$' + parseFloat(data).toFixed(2);                
                }            
            },            
            {                
                data: 'descripcion',                
                render: function(data) {                    
                    return data ? data : '-';                
                }            
            },            
            { data: 'metodo_pago' },            
            { data: 'fecha_carga' },            
            { data: 'fecha_gasto' },            
            {                
                data: 'notas',                
                render: function(data) {                    
                    return data ? data : '-';                
                }            
            },            
            { data: 'estado' },            
            {                
                data: null,                
                render: function(data, type, row) {
        const estado = String(row.estado).trim().toLowerCase();
        
        if (estado === 'eliminado') {
            return `<button class="btn-primary" onclick="editarGasto(${data.id_gasto})">Editar</button>
              <button class="btn-danger" onclick="restaurar(${data.id_gasto})">restaurar</button>
            `;
            
        }
        
        return `<button class="btn-primary" onclick="editarGasto(${data.id_gasto})">Editar</button>
                <button class="btn-danger" onclick="borrarGasto(${data.id_gasto})">Eliminar</button>`;
    }   
            }        
        ],        
        order: [[4, 'desc']],        
        pageLength: 10,
        language: {
            url: "https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json"
        }
    });

 
    $('#btnEliminados').click(function() {        
        tabla.column(7).search('Eliminado').draw();        
        $(this).removeClass('btn-secondary').addClass('btn-primary');        
        $('#btnTodos').removeClass('btn-primary').addClass('btn-secondary');    
    });

    $('#btnTodos').click(function() {        
        tabla.column(7).search('').draw();        
        $(this).removeClass('btn-secondary').addClass('btn-primary');        
        $('#btnEliminados').removeClass('btn-primary').addClass('btn-secondary');    
    });

       
    $('#editarForm').submit(function(e) {        
        e.preventDefault();        
        actualizarGasto();    
    });
});

function editarGasto(id) {    
    $.post('api_gastos.php', {        
        accion: 'obtener_para_editar',        
        id: id    
    }, function(response) {
       
        if (typeof response === 'string') {
            try {
                response = JSON.parse(response);
            } catch(e) {
                console.error('Error al parsear respuesta:', response);
                alert('Error: Respuesta inválida del servidor');
                return;
            }
        }

        if (response.success) {            
            const data = response.data;            
                    
            $('#gastoId').val(data.id_gasto);            
            $('#editMonto').val(data.monto);            
            $('#editDescripcion').val(data.descripcion || '');            
            $('#editFechaGasto').val(data.fecha_gasto || '');            
            $('#editNotas').val(data.notas || '');            
            
                       
            const selectCategoria = $('#editCategoria');            
            selectCategoria.empty();            
            response.categorias.forEach(function(categoria) {                
                const selected = categoria.id_categoria == data.categoria_id ? 'selected' : '';                
                selectCategoria.append(`<option value="${categoria.id_categoria}" ${selected}>${categoria.nombre}</option>`);            
            });

                      
            const selectMetodo = $('#editMetodo');            
            selectMetodo.empty();            
            response.metodos.forEach(function(metodo) {                
                const selected = metodo.id_metodo == data.id_metodo ? 'selected' : '';                
                selectMetodo.append(`<option value="${metodo.id_metodo}" ${selected}>${metodo.nombre}</option>`);            
            });

                        
           
                      
            $('#modalOverlay').show();            
            $('#editarModal').show();        
        } else {            
            alert(response.error || 'Error al obtener datos del gasto');        
        }    
    }).fail(function(xhr, status, error) {
        console.error('Error de conexión:', xhr.responseText);
        alert('Error de conexión. Verifica la consola para más detalles.');    
    });
}


function cerrarModal() {    
    $('#modalOverlay').hide();    
    $('#editarModal').hide();
}


function actualizarGasto() {    
    const formData = {        
        accion: 'actualizar',        
        id: $('#gastoId').val(),        
        categoria_id: $('#editCategoria').val(),        
        monto: $('#editMonto').val(),        
        descripcion: $('#editDescripcion').val(),        
        id_metodo: $('#editMetodo').val(),
        fecha_gasto: $('#editFechaGasto').val(),  
        notas: $('#editNotas').val()           
    };
    
    $.post('api_gastos.php', formData, function(response) {
        
        if (typeof response === 'string') {
            try {
                response = JSON.parse(response);
            } catch(e) {
                console.error('Error al parsear respuesta:', response);
                alert('Error: Respuesta inválida del servidor');
                return;
            }
        }

        if (response.success) {            
            alert('Gasto actualizado exitosamente');            
            cerrarModal();            
            $('#tablaGastos').DataTable().ajax.reload();        
        } else {            
            alert(response.error || 'Error al actualizar gasto');        
        }    
    }).fail(function(xhr, status, error) {
        console.error('Error de conexión:', xhr.responseText);
        alert('Error de conexión al actualizar gasto. Verifica la consola para más detalles.');    
    });
}

function borrarGasto(id) {    
    if (confirm('¿Está seguro de que desea eliminar este gasto?')) {        
        $.post('api_gastos.php', {            
            accion: 'borrar',            
            id: id        
        }, function(response) {
           
            if (typeof response === 'string') {
                try {
                    response = JSON.parse(response);
                } catch(e) {
                    console.error('Error al parsear respuesta:', response);
                    alert('Error: Respuesta inválida del servidor');
                    return;
                }
            }

            if (response.success) {                
                alert('Gasto eliminado exitosamente');                
                $('#tablaGastos').DataTable().ajax.reload();            
            } else {                
                alert(response.error || 'Error al eliminar gasto');            
            }        
        }).fail(function(xhr, status, error) {
            console.error('Error de conexión:', xhr.responseText);
            alert('Error de conexión al eliminar gasto. Verifica la consola para más detalles.');        
        });    
    }
}
function restaurar(id) {
    if (confirm('¿Está seguro de que desea restaurar este gasto?')) {
        $.post('api_gastos.php', {
            accion: 'restaurar',
            id: id
        }, function(response) {
            if (response.success) {
                alert('gasto restaurado exitosamente');
                $('#tablaGastos').DataTable().ajax.reload();
            } else {
                alert(response.error || 'Error al restaurar gasto');
            }
        }).fail(function() {
            alert('Error de conexión al restaurar gasto');
        });
    }
}
