$(document).ready(function() {
   
    const tabla = $('#tablaLimites').DataTable({
        ajax: {
            url: 'api_limites.php',
            type: 'POST',
            data: {
                accion: 'listar'
            },
            dataSrc: ''
        } ,
        columns: [
            { data: 'monto', render: function(data) {                    
                    return '$' + parseFloat(data).toFixed(2);                
                }      },
            { data: 'fecha_inicio' },
            { data: 'fecha_fin' },
            
            { data: 'activo' ,
                render: function(data) {
                    return data == 1 ? 'si' : 'no';
                }
            },
            
            {
                data: null,
                       

 render: function(data, type, row) {
        const activo = row.activo;
        
        if (activo == 1) {
            
            return `<button class="btn-primary" onclick="editarLimite(${data.id_limite})">Editar</button>
                    <button class="btn-danger" onclick="desactivarLimite(${data.id_limite})">Desactivar</button>`;
        }
        
        return `<button class="btn-primary" onclick="editarLimite(${data.id_limite})">Editar</button>
                <button class="btn-danger" onclick="ActivarLimite(${data.id_limite})">activar</button>`;
    }
                
            }
        ],
        order: [[0, 'asc']],
        pageLength: 10,
        language: {

     
    url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
    }
    });

   
    $('#btnEliminados').click(function() {
        tabla.column(3).search('no').draw();
        $(this).removeClass('btn-secondary').addClass('btn-primary');
        $('#btnTodos').removeClass('btn-primary').addClass('btn-secondary');
        tabla.draw(); 
    });

    $('#btnTodos').click(function() {
        tabla.column(3).search('si').draw();
        $(this).removeClass('btn-secondary').addClass('btn-primary');
        $('#btnEliminados').removeClass('btn-primary').addClass('btn-secondary');
        tabla.draw(); 
    });

    
    $('#btnAgregar').click(function() {
        abrirModalAgregar();
    });

    


    
    $('#editarForm').submit(function(e) {
        e.preventDefault();
        actualizarLimite();
    });
});


function abrirModalAgregar() {
    $('#modalOverlay').show();
    $('#agregarModal').show();
}


function cerrarModalAgregar() {
    $('#modalOverlay').hide();
    $('#agregarModal').hide();
}




function editarLimite(id) {
    $.post('api_limites.php', {
        accion: 'obtener_para_editar',
        id: id
    }, function(response) {
        if (response.success) {
            const data = response.data;
            
            $('#limiteId').val(data.id_limite);
            $('#editMonto').val(data.monto);
            $('#editFechaInicio').val(data.fecha_inicio);
            $('#editFechaFin').val(data.fecha_fin);
            
            $('#modalOverlay').show();
            $('#editarModal').show();
        } else {
            alert(response.error || 'Error al obtener datos del Limite');
        }
    }).fail(function() {
        alert('Error de conexión');
    });
}


function cerrarModal() {
    $('#modalOverlay').hide();
    $('#editarModal').hide();
}

function actualizarLimite() {
    const formData = {
        accion: 'actualizar',
        id: $('#limiteId').val(),
        monto: $('#editMonto').val(),
        fecha_inicio: $('#editFechaInicio').val(),
        fecha_fin: $('#editFechaFin').val(),
      
    };

    $.post('api_limites.php', formData, function(response) {
        if (response.success) {
            alert('Limite actualizado exitosamente');
            cerrarModal();
            $('#tablaLimites').DataTable().ajax.reload();
        } else {
            alert(response.error || 'Error al actualizar Limite');
        }
    }).fail(function() {
        alert('Error de conexión al actualizar Limite');
    });
}


function desactivarLimite(id) {
    if (confirm('¿Está seguro de que desea desactivar este Limite?')) {
        $.post('api_limites.php', {
            accion: 'desactivar',
            id: id
        }, function(response) {
            if (response.success) {
                alert('Limite desactivado exitosamente');
                $('#tablaLimites').DataTable().ajax.reload();
            } else {
                alert(response.error || 'Error al desactivar Limite');
            }
        }).fail(function() {
            alert('Error de conexión al desactivar Limite');
        });
    }
}

function ActivarLimite(id) {
    if (confirm('¿Está seguro de que desea activar este Limite?')) {
        $.post('api_limites.php', {
            accion: 'activar',
            id: id
        }, function(response) {
            if (response.success) {
                alert('Limite activado exitosamente');
                $('#tablaLimites').DataTable().ajax.reload();
            } else {
                alert(response.error || 'Error al activar Limite');
            }
        }).fail(function() {
            alert('Error de conexión al activar Limite');
        });
    }
}
