<?php
session_start();
require_once __DIR__ . '/../includes/tema.php';
require_once '../conexion/conexion.php';
$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = trim($_POST['token'] ?? '');
    $password = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if (empty($token)) {
        $mensaje = "<p class='error'>Debes ingresar el token que recibiste por correo.</p>";
    } elseif (empty($password) || empty($password2)) {
        $mensaje = "<p class='error'>Ambos campos de contraseña son obligatorios.</p>";
    } elseif ($password !== $password2) {
        $mensaje = "<p class='error'>Las contraseñas no coinciden.</p>";
    } elseif (!preg_match('/^(?=.*[A-Z])(?=.*[0-9]).{6,}$/', $password)) {
        $mensaje = "<p class='error'>La contraseña debe tener al menos 6 caracteres, una letra mayúscula y un número.</p>";
    } else {
       
        $password_hashed = password_hash($password, PASSWORD_DEFAULT);

        $update = "UPDATE usuarios 
                   SET password = :password, reset_password_token = NULL 
                   WHERE reset_password_token = :token";
        $stmt = $pdo->prepare($update);
        $stmt->bindParam(':password', $password_hashed);
        $stmt->bindParam(':token', $token);

        if ($stmt->execute() && $stmt->rowCount() > 0) {
            $mensaje = "<p class='success'>Tu contraseña fue restablecida correctamente.<br>
                        Serás redirigido al login en 3 segundos...<br>
                        <a href='login.php'>Ir al login ahora</a></p>
                        <script>
                            setTimeout(function() {
                                window.location.href = 'login.php';
                            }, 3000);
                        </script>";
        } else {
            $mensaje = "<p class='error'>El token ingresado no es válido o ya fue usado.</p>";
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
    <title>Restablecer contraseña</title>
    <link rel="stylesheet" href="../css/cambiar.css">
    <link rel="icon" href="../assets/img/Logo.png" type="image/png">
</head>

<body class="<?= htmlspecialchars(clase_tema($pdo ?? null)) ?>">
    <div class="container">
        <p class="folio">Nueva clave</p>
        <h2>Restablecer contraseña</h2>
        <p class="auth-bajada">Ingresá el token que recibiste y tu nueva contraseña.</p>
        <form method="POST" action="">
            <div class="input-group">
                <input type="text"
                    id="token"
                    name="token"
                    placeholder="Ingresa tu token"
                    required>
            </div>

            <div class="input-group">
                <input type="password"
                    id="password"
                    name="password"
                    placeholder="Nueva contraseña"
                    required
                    pattern="(?=.*[A-Z])(?=.*\d).{6,}"
                    title="La contraseña debe tener al menos 6 caracteres, una letra mayúscula y un número">
                <img src="../assets/img/ojo_abierto.png"
                    alt="Mostrar contraseña"
                    class="toggle-password"
                    data-target="password">
            </div>

            <div class="input-group">
                <input type="password"
                    id="password2"
                    name="password2"
                    placeholder="Repetir contraseña"
                    required
                    pattern="(?=.*[A-Z])(?=.*\d).{6,}"
                    title="La contraseña debe tener al menos 6 caracteres, una letra mayúscula y un número">
                <img src="../assets/img/ojo_abierto.png"
                    alt="Mostrar contraseña"
                    class="toggle-password"
                    data-target="password2">
            </div>

            <button type="submit">Restablecer</button>
            <?php if (!empty($mensaje)) echo $mensaje; ?>
        </form>
    </div>
    <script src="../js/ocultar_contraseña.js"></script>
</body>
</html>