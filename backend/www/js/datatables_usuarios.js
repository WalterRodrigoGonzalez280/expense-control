$(document).ready(function() {
   
    const tabla = $('#tablaUsuarios').DataTable({
        serverSide: true,
        processing: true,
        ajax: {
            url: 'api_usuarios.php',
            type: 'POST',
            data: function(d) {
                d.accion = 'listar';
                return d;
            },
            dataSrc: 'data'
        },
        columns: [
            { data: 'id' },
            { data: 'nombre' },
            { data: 'email' },
            { 
                data: 'correo_activado',
                render: function(data) {
                    return data == 1 ? 'Sí' : 'No';
                }
            },
            { data: 'rol' },
            { data: 'estado' },
            { data: 'creacion' },
            {
                data: null,
                       

 render: function(data, type, row) {
        const estado = String(row.estado).trim().toLowerCase();
        
        if (estado === 'eliminado') {
            return `<button class="btn-primary" onclick="editarUsuario(${row.id})">Editar</button>`;
        }
        
        return `<button class="btn-primary" onclick="editarUsuario(${row.id})">Editar</button>
                <button class="btn-danger" onclick="borrarUsuario(${row.id})">Eliminar</button>`;
    }
                
            }
        ],
        order: [[0, 'asc']],
        pageLength: 10,
        language: {

     
    url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
    }
    });

   
    $('#btnCancelados').click(function() {
        tabla.column(5).search('Eliminado').draw();
        $(this).removeClass('btn-secondary').addClass('btn-primary');
        $('#btnTodos').removeClass('btn-primary').addClass('btn-secondary');
        tabla.draw(); 
    });

    $('#btnTodos').click(function() {
        tabla.column(5).search('').draw();
        $(this).removeClass('btn-secondary').addClass('btn-primary');
        $('#btnCancelados').removeClass('btn-primary').addClass('btn-secondary');
        tabla.draw(); 
    });

    
    $('#btnAgregar').click(function() {
        abrirModalAgregar();
    });

    
    $('#agregarForm').submit(function(e) {
        e.preventDefault();
        crearUsuario();
    });

    
    $('#editarForm').submit(function(e) {
        e.preventDefault();
        actualizarUsuario();
    });
});


function abrirModalAgregar() {
    // Limpiar formulario
    $('#agregarForm')[0].reset();
    
   
    $.post('api_usuarios.php', {
        accion: 'obtener_roles_estados'
    }, function(response) {
        if (response.success) {
            // Llenar select de roles
            const selectRol = $('#nuevoRol');
            selectRol.empty().append('<option value="">Seleccionar rol...</option>');
            response.roles.forEach(function(rol) {
                selectRol.append(`<option value="${rol.id_rol}">${rol.nombre}</option>`);
            });

            
            const selectEstado = $('#nuevoEstado');
            selectEstado.empty().append('<option value="">Seleccionar estado...</option>');
            response.estados.forEach(function(estado) {
                selectEstado.append(`<option value="${estado.id_estado}">${estado.nombre}</option>`);
            });
        }
    }).fail(function() {
        alert('Error al cargar roles y estados');
    });

    
    $('#modalOverlay').show();
    $('#agregarModal').show();
}


function cerrarModalAgregar() {
    $('#modalOverlay').hide();
    $('#agregarModal').hide();
}


function crearUsuario() {
    const formData = {
        accion: 'crear',
        nombre: $('#nuevoNombre').val(),
        email: $('#nuevoEmail').val(),
        contrasena: $('#nuevaContrasena').val(),
        is_active: $('#nuevoCorreoActivado').val(),
        rol_id: $('#nuevoRol').val(),
        estado_id: $('#nuevoEstado').val()
    };

    $.post('api_usuarios.php', formData, function(response) {
        if (response.success) {
            alert('Usuario creado exitosamente');
            cerrarModalAgregar();
            $('#tablaUsuarios').DataTable().ajax.reload();
        } else {
            alert(response.error || 'Error al crear usuario');
        }
    }).fail(function() {
        alert('Error de conexión al crear usuario');
    });
}


function editarUsuario(id) {
    $.post('api_usuarios.php', {
        accion: 'obtener_para_editar',
        id: id
    }, function(response) {
        if (response.success) {
            const data = response.data;
            
          
            $('#userId').val(data.id);
            $('#editNombre').val(data.nombre);
            $('#editEmail').val(data.email);
            $('#editCorreoActivado').val(data.correo_activado);
            
            
            const selectRol = $('#editRol');
            selectRol.empty();
            response.roles.forEach(function(rol) {
                const selected = rol.id_rol == data.rol_id ? 'selected' : '';
                selectRol.append(`<option value="${rol.id_rol}" ${selected}>${rol.nombre}</option>`);
            });

           
            const selectEstado = $('#editEstado');
            selectEstado.empty();
            response.estados.forEach(function(estado) {
                const selected = estado.id_estado == data.estado_id ? 'selected' : '';
                selectEstado.append(`<option value="${estado.id_estado}" ${selected}>${estado.nombre}</option>`);
            });

       
            $('#modalOverlay').show();
            $('#editarModal').show();
        } else {
            alert(response.error || 'Error al obtener datos del usuario');
        }
    }).fail(function() {
        alert('Error de conexión');
    });
}


function cerrarModal() {
    $('#modalOverlay').hide();
    $('#editarModal').hide();
}

function actualizarUsuario() {
    const formData = {
        accion: 'actualizar',
        id: $('#userId').val(),
        nombre: $('#editNombre').val(),
        email: $('#editEmail').val(),
        correo_activado: $('#editCorreoActivado').val(),
        rol_id: $('#editRol').val(),
        estado_id: $('#editEstado').val()
    };

    $.post('api_usuarios.php', formData, function(response) {
        if (response.success) {
            alert('Usuario actualizado exitosamente');
            cerrarModal();
            $('#tablaUsuarios').DataTable().ajax.reload();
        } else {
            alert(response.error || 'Error al actualizar usuario');
        }
    }).fail(function() {
        alert('Error de conexión al actualizar usuario');
    });
}


function borrarUsuario(id) {
    if (confirm('¿Está seguro de que desea eliminar este usuario?')) {
        $.post('api_usuarios.php', {
            accion: 'borrar',
            id: id
        }, function(response) {
            if (response.success) {
                alert('Usuario eliminado exitosamente');
                $('#tablaUsuarios').DataTable().ajax.reload();
            } else {
                alert(response.error || 'Error al eliminar usuario');
            }
        }).fail(function() {
            alert('Error de conexión al eliminar usuario');
        });
    }
}
