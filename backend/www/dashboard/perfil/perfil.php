<?php
session_start();
require_once __DIR__ . '/../../includes/tema.php';
require_once '../../conexion/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../../login/login.php");
    exit;
}

$usuario_id = $_SESSION['usuario_id'];

$stmt = $pdo->prepare("
    SELECT email, nombre, rol_id, foto_tipo, CRC32(foto) AS foto_crc, (foto IS NOT NULL) AS tiene_foto
    FROM usuarios
    WHERE id = ?
");
$stmt->execute([$usuario_id]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

$email     = $usuario['email'] ?? '';
$nombre    = $usuario['nombre'] ?? '';
$rolNombre = ((int)($usuario['rol_id'] ?? 2) === 1) ? 'Administrador' : 'Usuario';
$tieneFoto = !empty($usuario['tiene_foto']) && !empty($usuario['foto_tipo']);

if ($tieneFoto) {
    $fotoUrl = "foto.php?v=" . $usuario['foto_crc'];
} else {
    $fotoUrl = "../../assets/img/usuario_default.png";
}

$mensaje = null;
$mensajeEsError = false;
if (isset($_SESSION['mensaje'])) {
    $mensaje = trim($_SESSION['mensaje']);
    $mensajeEsError = (bool)preg_match('/error|no es|no se|inválid/i', $mensaje);
    unset($_SESSION['mensaje']);
}
?>
<!DOCTYPE html>
<html lang="es"<?= clase_paleta($pdo ?? null) ? ' class="paleta-verde"' : '' ?>>
<head>
<link rel="stylesheet" href="../../css/temas.css">
<link rel="stylesheet" href="../../css/base.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar perfil · Expense Control</title>
    <link rel="icon" href="../../assets/img/Logo.png" type="image/png">
    <link rel="stylesheet" href="../../css/perfil.css">
</head>
<body class="<?= htmlspecialchars(clase_tema($pdo ?? null)) ?>">

<div class="perfil-pagina">
    <header class="perfil-barra">
        <div>
            <p class="folio">Expense Control · Cuenta</p>
            <h1>Editar perfil</h1>
        </div>
        <a href="../dashboard.php" class="btn-volver-header">Volver al dashboard</a>
    </header>

    <?php if ($mensaje): ?>
        <div class="<?= $mensajeEsError ? 'mensaje-error' : 'mensaje-ok' ?>" role="status">
            <?= htmlspecialchars($mensaje) ?>
        </div>
    <?php endif; ?>

    <div class="perfil-layout">
        <aside class="perfil-resumen">
            <div class="resumen-avatar-wrap">
                <img
                    src="<?= htmlspecialchars($fotoUrl) ?>"
                    alt="Foto de perfil de <?= htmlspecialchars($nombre) ?>"
                    class="foto-perfil"
                    id="avatarResumen"
                >
            </div>

            <div class="resumen-identidad">
                <span class="resumen-rol"><?= htmlspecialchars($rolNombre) ?></span>
                <h2><?= htmlspecialchars($nombre) ?></h2>
                <p class="resumen-email"><?= htmlspecialchars($email) ?></p>
            </div>

            <dl class="resumen-meta">
                <div>
                    <dt>Foto</dt>
                    <dd><?= $tieneFoto ? 'Personalizada' : 'Por defecto' ?></dd>
                </div>
                <div>
                    <dt>Acceso</dt>
                    <dd>Correo verificado</dd>
                </div>
            </dl>

            <nav class="resumen-nav" aria-label="Accesos rápidos de cuenta">
                <a href="#datos-personales">Datos personales</a>
                <a href="#foto-perfil">Foto de perfil</a>
                <a href="#seguridad">Seguridad</a>
                <a href="../preferencias/preferencias.php" class="resumen-nav-externo">Preferencias →</a>
            </nav>
        </aside>

        <main class="perfil-secciones">
            <section class="seccion-card" id="datos-personales">
                <div class="seccion-cabecera">
                    <p class="folio">01 · Identidad</p>
                    <h3>Datos personales</h3>
                    <p class="seccion-desc">Información visible en tu panel y en los reportes de gastos.</p>
                </div>

                <form action="cambiar_nombre.php" method="POST" class="perfil-form">
                    <div class="form-grid">
                        <div class="campo">
                            <label for="nuevo_nombre">Nombre para mostrar</label>
                            <input
                                type="text"
                                id="nuevo_nombre"
                                name="nuevo_nombre"
                                value="<?= htmlspecialchars($nombre) ?>"
                                required
                                maxlength="100"
                                placeholder="Tu nombre completo"
                            >
                        </div>

                        <div class="campo">
                            <label for="email_readonly">Correo electrónico</label>
                            <input
                                type="email"
                                id="email_readonly"
                                value="<?= htmlspecialchars($email) ?>"
                                readonly
                                tabindex="-1"
                            >
                            <span class="campo-ayuda">El correo identifica tu cuenta y no puede modificarse aquí.</span>
                        </div>
                    </div>

                    <div class="seccion-acciones">
                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    </div>
                </form>
            </section>

            <section class="seccion-card" id="foto-perfil">
                <div class="seccion-cabecera">
                    <p class="folio">02 · Imagen</p>
                    <h3>Foto de perfil</h3>
                    <p class="seccion-desc">Elegí una imagen cuadrada en formato JPG, PNG o WebP para mejores resultados.</p>
                </div>

                <form action="cambiar_foto.php" method="POST" enctype="multipart/form-data" class="perfil-form">
                    <div class="foto-editor">
                        <img
                            src="<?= htmlspecialchars($fotoUrl) ?>"
                            alt="Vista previa de foto de perfil"
                            class="foto-preview"
                            id="avatarPreview"
                        >
                        <div class="foto-controles">
                            <label for="nueva_foto" class="file-drop">
                                <span class="file-drop-titulo" id="fileDropLabel">Seleccionar imagen desde tu equipo</span>
                                <span class="file-drop-sub">Formatos compatibles: JPG, PNG, GIF o WebP</span>
                                <input type="file" id="nueva_foto" name="nueva_foto" accept="image/*" required>
                            </label>
                        </div>
                    </div>

                    <div class="seccion-acciones">
                        <button type="submit" class="btn btn-primary">Subir foto</button>
                        <?php if ($tieneFoto): ?>
                        <form
                            action="eliminar_foto.php"
                            method="POST"
                            onsubmit="return confirm('¿Seguro que querés eliminar tu foto de perfil?');"
                        >
                            <button type="submit" class="btn btn-danger">Eliminar foto</button>
                        </form>
                        <?php endif; ?>
                    </div>
                </form>

                
            </section>

            <section class="seccion-card" id="seguridad">
                <div class="seccion-cabecera">
                    <p class="folio">03 · Acceso</p>
                    <h3>Seguridad</h3>
                </div>

                <div class="seguridad-fila">
                    <div>
                        <strong>Contraseña de acceso</strong>
                        <span>Te enviaremos un código temporal a <em><?= htmlspecialchars($email) ?></em> para restablecerla de forma segura.</span>
                    </div>
                    <form action="../../login/recuperar.php" method="GET">
                        <button type="submit" class="btn btn-secondary">Cambiar contraseña</button>
                    </form>
                </div>
            </section>
        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('nueva_foto');
    const label = document.getElementById('fileDropLabel');
    const preview = document.getElementById('avatarPreview');
    const resumen = document.getElementById('avatarResumen');

    if (!input) return;

    input.addEventListener('change', () => {
        const file = input.files && input.files[0];
        if (!file) return;
        label.textContent = file.name;
        if (file.type.startsWith('image/')) {
            const url = URL.createObjectURL(file);
            if (preview) preview.src = url;
            if (resumen) resumen.src = url;
        }
    });
});
</script>
</body>
</html>
