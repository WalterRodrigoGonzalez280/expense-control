<?php
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../../login/login.php");
    exit();
}

require_once  '../../conexion/conexion.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nuevoNombre = trim($_POST['nuevo_nombre']);
    $idUsuario = $_SESSION['usuario_id'];

    if (!empty($nuevoNombre)) {
        $sql = "UPDATE usuarios SET nombre = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);

        if ($stmt->execute([$nuevoNombre, $idUsuario])) {
            $_SESSION['mensaje'] = "Nombre actualizado correctamente.";
        } else {
            $_SESSION['mensaje'] = " Error al actualizar.";
        }
    }
    header("Location: perfil.php");
    exit();
}
