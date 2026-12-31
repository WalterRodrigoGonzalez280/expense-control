$(document).ready(function() {

  
    const tabla = $('#tablaCategorias').DataTable({
        ajax: {
            url: 'api_categorias_usuario.php',
            type: 'POST',
            data: { accion: 'listar' },
            dataSrc: ''
        },
        columns: [
            { data: 'id_categoria' },
            { data: 'nombre_categoria' },
            { data: 'fecha_creacion' },
            { data: 'id_estado', visible: false },
            { 
                data: null,
                render: function(data, type, row){
                    return renderAcciones(row);
                }
            }
        ],
        order: [[0, 'asc']],
        pageLength: 10,
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' }
    });

    function renderAcciones(rowData){
        let html = `<button class="editar" onclick="editarCategoria(${rowData.id_categoria})">Editar</button> `;
        if(rowData.id_estado == 2){
            html += `<button class="ocultar" onclick="ocultarCategoria(${rowData.id_categoria}, this)">Ocultar</button>`;
        } else if(rowData.id_estado == 6){
            html += `<button class="restaurar" onclick="restaurarCategoria(${rowData.id_categoria}, this)">Restaurar</button>`;
        }
        return html;
    }

    $('#btnOcultas').click(() => {
        tabla.column(3).search('6').draw(); 
    });
    $('#btnTodos').click(() => {
        tabla.column(3).search('2|6', true, false).draw(); 
    });

   
    $('#cancelarEdicion').click(() => cerrarModal());
});



function editarCategoria(id){
    $.post('api_categorias_usuario.php', { accion:'obtener_para_editar', id:id }, function(res){
        if(res.success){
            $('#catId').val(res.data.id_categoria);
            $('#nuevoNombre').val(res.data.nombre_categoria);
            $('#modalOverlay, #editarModal').show();
        } else { 
            alert(res.error); 
        }
    }, "json");
}


$('#editarForm').submit(function(e){
    e.preventDefault();
    const id = $('#catId').val();
    const nombre = $('#nuevoNombre').val();

    $.post('api_categorias_usuario.php', {
        accion: 'actualizar',
        id_categoria: id,
        nombre_categoria: nombre,
        estado_id: 2 // 
    }, function(res){
        alert(res.message || res.error);
        if(res.success){
            cerrarModal();
            $('#tablaCategorias').DataTable().ajax.reload();
        }
    }, "json");
});


function ocultarCategoria(id, btn){
    if(!confirm('¿Desea ocultar esta categoría?')) return;

    $.post('api_categorias_usuario.php', { accion:'borrar', id_categoria:id }, function(res){
        alert(res.message || res.error);
        if(res.success){
            const tabla = $('#tablaCategorias').DataTable();
            let row = tabla.row($(btn).parents('tr'));
            let rowData = row.data();
            rowData.id_estado = 6; 
            row.data(rowData).invalidate();
        }
    }, "json");
}


function restaurarCategoria(id, btn){
    if(!confirm('¿Desea restaurar esta categoría?')) return;

    $.post('api_categorias_usuario.php', { accion:'restaurar', id_categoria:id }, function(res){
        alert(res.message || res.error);
        if(res.success){
            const tabla = $('#tablaCategorias').DataTable();
            let row = tabla.row($(btn).parents('tr'));
            let rowData = row.data();
            rowData.id_estado = 2; 
            row.data(rowData).invalidate();
        }
    }, "json");
}

function cerrarModal(){
    $('#modalOverlay, #editarModal').hide();
}
