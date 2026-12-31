<?php
session_start();
require_once  '../../conexion/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../../login/login.php");
    exit;
}

$usuario_id = $_SESSION['usuario_id'];

// Poner la foto en NULL
$stmt = $pdo->prepare("UPDATE usuarios SET foto = NULL, foto_tipo = NULL WHERE id = ?");
if ($stmt->execute([$usuario_id])) {
    $_SESSION['mensaje'] = " Foto eliminada correctamente.";
} else {
    $_SESSION['mensaje'] = "Error al eliminar la foto.";
}

header("Location: perfil.php");
exit;
?>