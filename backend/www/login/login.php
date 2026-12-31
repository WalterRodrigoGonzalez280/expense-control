<?php
session_start();
require_once __DIR__ . '/../includes/tema.php';
require_once __DIR__ . '/../conexion/conexion.php';
require_once __DIR__ . '/funciones_login.php';

$mensaje = '';
$tiempo_bloqueo = 15;
$max_intentos = 5;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $mensaje = "Complete todos los campos";
    } else {
        try {
            $usuario = obtenerUsuario($pdo, $email);

            if ($usuario) {
                if (usuarioBloqueado($usuario)) {
                    $tiempo_restante = ceil((strtotime($usuario['bloqueado_hasta']) - time()) / 60);
                    $mensaje = "Cuenta bloqueada temporalmente. Intente nuevamente en $tiempo_restante minutos.";
                } elseif ($usuario['is_active'] != 1) {
                    $_SESSION['user_email'] = $email;
                    $_SESSION['user_token'] = $usuario['token'];
                    echo "<script>
            alert('Tu cuenta no está activada. Serás redirigido a la página de activación.');
            window.location.href = '../registro/activar.php';
        </script>";
                    exit;
                } elseif (password_verify($password, $usuario['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['usuario_id'] = $usuario['id'];
                    $_SESSION['usuario_email'] = $usuario['email'];
                    $_SESSION['usuario_nombre'] = $usuario['nombre'];
                    $_SESSION['logueado'] = true;
                    $_SESSION['rol_id'] = $usuario['rol_id'];
                    header("Location: ../dashboard/dashboard.php");
                    exit;
                } else {
                    actualizarIntentosUsuario($pdo, $email, true);
                    $usuario_actualizado = obtenerUsuario($pdo, $email);

        if ($usuario_actualizado['intentos_fallidos'] >= $max_intentos) {
            bloquearUsuario($pdo, $email, $tiempo_bloqueo);
            $mensaje = "Demasiados intentos fallidos. Su cuenta ha sido bloqueada por $tiempo_bloqueo minutos.";
        } else {
            $intentos_restantes = $max_intentos - $usuario_actualizado['intentos_fallidos'];
            $mensaje = "Email o contraseña incorrectos. Le quedan $intentos_restantes intentos.";
        }
    }
} else {
    $mensaje = "Email o contraseña incorrectos";
}

        } catch (PDOException $e) {
            $mensaje = "Error en el sistema. Intente más tarde.";
            error_log("Error de login: " . $e->getMessage());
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
    <title>Login</title>
    <link rel="stylesheet" href="../css/login.css">
    <link rel="icon" href="../assets/img/Logo.png" type="image/png">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body class="<?= htmlspecialchars(clase_tema($pdo ?? null)) ?>">
    <div class="login-container">
        <p class="folio">Expense Control · Acceso</p>
        <h2>Iniciar sesión</h2>

        <?php if (!empty($mensaje)): ?>
            <p class="mensaje-error"><?= htmlspecialchars($mensaje) ?></p>
        <?php endif; ?>

        <form action="" method="post">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" placeholder="tu@correo.com" required>

            <label for="password">Contraseña</label>
            <div class="password-wrapper">
                <input type="password" id="password" name="password" placeholder="Tu contraseña" required>
                <img src="../assets/img/ojo_abierto.png" alt="Mostrar contraseña" class="toggle-password" data-target="password">
            </div>

            <button type="submit">Ingresar</button>
            <p><a href="../registro/registro.php">¿No tenés cuenta? Registrate aquí</a></p>
            <p><a href="recuperar.php">¿Olvidaste tu contraseña?</a></p>
        </form>
    </div>
    <script src="../js/ocultar_contraseña.js"></script>
</body>

</html>