<?php
session_start();
require_once __DIR__ . '/../includes/tema.php';
require_once '../conexion/conexion.php';
require_once __DIR__ . '/../includes/correo_async.php';
$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $correo = trim($_POST['correo'] ?? '');
    
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $mensaje = "<p class='mensaje-error'>Correo no válido.</p>";
    } else {
        try {
            $query = "SELECT id FROM usuarios WHERE email = :correo LIMIT 1";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':correo', $correo);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $token = bin2hex(random_bytes(4));

                $update = "UPDATE usuarios SET reset_password_token = :token WHERE email = :correo";
                $update_stmt = $pdo->prepare($update);
                $update_stmt->bindParam(':token', $token);
                $update_stmt->bindParam(':correo', $correo);
                $update_stmt->execute();

                $resultado = enviarTokenAsync($pdo, 'cambio', $correo, $token);
                if ($resultado === true) {
                    $mensaje = "<p class='mensaje-ok'>
                    Se ha enviado el token a tu correo <br>
                    <a href='cambiar.php'>Toca aquí para restablecer contraseña</a></p>
                    <script>
                        setTimeout(function() {
                            window.location.href = 'cambiar.php';
                        }, 3000);
                    </script>";
                } else {
                    $mensaje = "<p class='mensaje-error'>Error al programar el envío del correo. Verificá la configuración de email.</p>";
                }
            } else {
                $mensaje = "<p class='mensaje-error'>No existe ninguna cuenta con ese correo.</p>";
            }
        } catch (Exception $e) {
            $mensaje = "<p class='mensaje-error'>Error en la base de datos: " . $e->getMessage() . "</p>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es"<?= clase_paleta($pdo ?? null) ? ' class="paleta-verde"' : '' ?>>

<head>
<link rel="stylesheet" href="../css/temas.css">
<link rel="stylesheet" href="../css/base.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar contraseña</title>
    <link rel="stylesheet" href="../css/recuperar.css">
    <link rel="icon" href="../assets/img/Logo.png" type="image/png">
</head>

<body class="<?= htmlspecialchars(clase_tema($pdo ?? null)) ?>">
    <div class="container">
        <p class="folio">Recuperar acceso</p>
        <h2>¿Olvidaste tu contraseña?</h2>
        <p class="auth-bajada">Ingresá tu correo y te enviamos un token para restablecerla.</p>
        <form method="POST" action="">
            <label for="correo">Correo electrónico</label>
            <input type="email" id="correo" name="correo" placeholder="tu@correo.com" required>
            <button type="submit">Enviar token</button>
            <?php if (!empty($mensaje)) echo $mensaje; ?>
        </form>
        <div class="auth-links">
            <a href="login.php">Volver al login</a>
        </div>
    </div>
</body>

</html>
