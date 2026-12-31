<?php
session_start();
require_once __DIR__ . '/../../includes/tema.php';
require_once '../../conexion/conexion.php';

$usuario_id = $_SESSION['usuario_id'] ?? null;

if (!$usuario_id) {
    header("Location: ../../login/login.php");
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT modo_tema, notificaciones_app, paleta FROM configuraciones_usuario WHERE usuario_id = ?");
    $stmt->execute([$usuario_id]);
    $config = $stmt->fetch();
} catch (PDOException $e) {
    if ($e->getCode() !== '42S22') {
        throw $e;
    }
    $stmt = $pdo->prepare("SELECT modo_tema, notificaciones_app FROM configuraciones_usuario WHERE usuario_id = ?");
    $stmt->execute([$usuario_id]);
    $config = $stmt->fetch();
}

$tema = $config['modo_tema'] ?? tema_actual($pdo);
if (!in_array($tema, ['claro', 'oscuro'], true)) {
    $tema = 'claro';
}
$_SESSION['tema'] = $tema;
$notificaciones = $config['notificaciones_app'] ?? 0;
$paleta = $config['paleta'] ?? paleta_actual($pdo);
if (!in_array($paleta, ['morada', 'verde'], true)) {
    $paleta = 'morada';
}
$msg = $_GET['msg'] ?? '';
?>

<!DOCTYPE html>
<html lang="es"<?= clase_paleta($pdo ?? null) ? ' class="paleta-verde"' : '' ?>>
<head>
<link rel="stylesheet" href="../../css/temas.css">
<link rel="stylesheet" href="../../css/base.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuraciones del perfil</title>
    <link rel="icon" href="../../assets/img/Logo.png" type="image/png" sizes="16x16">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.css">
    <link rel="stylesheet" href="../../css/preferencias.css">
    <link rel="stylesheet" href="../../css/componentes.css">
</head>
<body class="<?= htmlspecialchars($tema) ?>"<?= $msg === 'guardado' ? ' data-toast-msg="Preferencias guardadas correctamente." data-toast-type="success"' : '' ?>>
<div class="placeholder-contenido perfil-preferencias">
    <p class="folio">Configuración · Apariencia</p>
    <h4>Preferencias</h4>

    <?php if ($msg === 'guardado'): ?>
        <p class="mensaje-exito"><i data-lucide="check-circle-2"></i> ¡Preferencias guardadas correctamente!</p>
    <?php endif; ?>

    <form action="procesar_config.php" method="post">
        <label>
            Tema:
            <select name="tema">
                <option value="claro" <?= $tema === 'claro' ? 'selected' : '' ?>>Claro</option>
                <option value="oscuro" <?= $tema === 'oscuro' ? 'selected' : '' ?>>Oscuro</option>
            </select>
        </label>
        <br><br>
        <label>
            Paleta de colores:
            <select name="paleta">
                <option value="morada" <?= $paleta === 'morada' ? 'selected' : '' ?>>Morada (original)</option>
                <option value="verde" <?= $paleta === 'verde' ? 'selected' : '' ?>>Verde</option>
            </select>
        </label>
        <br><br>
        <label>
            Notificaciones:
            <input type="checkbox" name="notificaciones" <?= $notificaciones ? 'checked' : '' ?>> Activadas
        </label>
        <br><br>
        <button type="submit" name="guardar">Guardar Preferencias</button>
    </form>

    <form action="../dashboard.php" method="GET" style="margin-top: 20px;">
        <button class="logout-btn" type="submit">Volver al Dashboard</button>
    </form>
</div>
<script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script>
<script src="../../js/componentes.js"></script>
</body>
</html>

