<?php
session_start();
require_once '../../conexion/conexion.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../../login/login.php");
    exit();
}

$usuario_id = $_SESSION['usuario_id'];

if (isset($_FILES['nueva_foto']) && $_FILES['nueva_foto']['error'] === UPLOAD_ERR_OK) {

    $infoImagen = getimagesize($_FILES['nueva_foto']['tmp_name']);
    if ($infoImagen === false) {
        $_SESSION['mensaje'] = " El archivo no es una imagen válida.";
        header("Location: perfil.php");
        exit();
    }

    $imagenData = file_get_contents($_FILES['nueva_foto']['tmp_name']);
    $tipoMime   = $infoImagen['mime'];

    $stmt = $pdo->prepare("UPDATE usuarios SET foto = ?, foto_tipo = ? WHERE id = ?");
    if ($stmt->execute([$imagenData, $tipoMime, $usuario_id])) {
        $_SESSION['mensaje'] = " Foto actualizada correctamente.";
    } else {
        $_SESSION['mensaje'] = "Error al actualizar la foto.";
    }

    header("Location: perfil.php");
    exit();

} else {
    $_SESSION['mensaje'] = "No se subió ninguna imagen o hubo un error en la carga.";
    header("Location: perfil.php");
    exit();
}
