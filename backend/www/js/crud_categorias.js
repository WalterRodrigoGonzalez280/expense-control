$(document).ready(function() {
    const tabla = $('#tablaCategorias').DataTable({
        ajax: {
            url: 'api_categorias.php',
            type: 'POST',
            data: { accion: 'listar' },
            dataSrc: ''
        },
        columns: [
            { data: 'id_categoria' },
            { data: 'nombre_categoria' },
            { data: 'fecha_creacion' },
            { data: 'estado' },
            {
                data: null,
                render: function(data, type, row) {
                    return `
                    <button class="editar" onclick="editarCategoria(${row.id_categoria})">Editar</button>
                    <button class="borrar" onclick="borrarCategoria(${row.id_categoria})">Eliminar</button>
                    `;
                }
            }
        ],
        order: [[0,'asc']],
        pageLength: 10,
        language: { url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' }
    });

    
    $('#btnAgregar').click(function() {
        $('#agregarForm')[0].reset();
        $.post('api_categorias.php', { accion: 'obtener_estados' }, function(res){
            const select = $('#nuevoEstado');
            select.empty();
            res.forEach(e => select.append(`<option value="${e.id_estado}">${e.nombre}</option>`));
        });
        $('#modalOverlay, #agregarModal').show();
    });

    $('#agregarForm').submit(function(e) {
        e.preventDefault();
        $.post('api_categorias.php', {
            accion: 'crear',
            nombre_categoria: $('#nuevoNombre').val(),
            estado_id: $('#nuevoEstado').val()
        }, function(res){
            alert(res.message || res.error);
            if(res.success) { cerrarModalAgregar(); tabla.ajax.reload(); }
        });
    });

   $('#editarForm').submit(function(e){
    e.preventDefault();
    $.post('api_categorias.php', {
        accion: 'actualizar',
        id_categoria: $('#catId').val(),
        nombre_categoria: $('#editNombre').val(),
        estado_id: $('#editEstado').val()
    }, function(res){
        alert(res.message || res.error);
        if(res.success){
            cerrarModal();
            $('#tablaCategorias').DataTable().ajax.reload();
        }
    }, "json");
});

    
    $('#btnEliminadas').click(function() {
        tabla.column(3).search('eliminado').draw();
    });

   
    $('#btnTodos').click(function() {
        tabla.column(3).search('').draw();
    });

    $('#btnDashboard').click(function() {
        window.location.href = 'dashboard.php';
    });
});

function cerrarModalAgregar() { $('#modalOverlay, #agregarModal').hide(); }
function cerrarModal() { $('#modalOverlay, #editarModal').hide(); }

function editarCategoria(id){
    $.post('api_categorias.php', { accion:'obtener_para_editar', id:id }, function(res){
        if(res.success){
           
            $('#catId').val(res.data.id_categoria);
            $('#editNombre').val(res.data.nombre_categoria);

            const select = $('#editEstado');
            select.empty();
            res.estados.forEach(e => {
                const selected = e.id_estado == res.data.id_estado ? 'selected' : '';
                select.append(`<option value="${e.id_estado}" ${selected}>${e.nombre}</option>`);
            });

            
            $('#modalOverlay, #editarModal').show();
        } else {
            alert(res.error);
        }
    }, "json"); 
}


function borrarCategoria(id){
    if(confirm('¿Desea eliminar esta categoría?')){
        $.post('api_categorias.php', { accion:'borrar', id_categoria:id }, function(res){
            alert(res.message || res.error);
            if(res.success) $('#tablaCategorias').DataTable().ajax.reload();
        });
    }
}