<?php
session_start();
require_once '../../conexion/conexion.php';

$usuario_id = $_SESSION['usuario_id'] ?? null;

if (!$usuario_id) {
    header("Location: ../../login/login.php");
    exit;
}

if (isset($_POST['guardar'])) {
    $tema = $_POST['tema'] ?? 'claro';
    if (!in_array($tema, ['claro', 'oscuro'], true)) {
        $tema = 'claro';
    }
    $notificaciones = isset($_POST['notificaciones']) ? 1 : 0;
    $paleta = $_POST['paleta'] ?? 'morada';
    if (!in_array($paleta, ['morada', 'verde'], true)) {
        $paleta = 'morada';
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO configuraciones_usuario (usuario_id, modo_tema, notificaciones_app, paleta)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                modo_tema = VALUES(modo_tema),
                notificaciones_app = VALUES(notificaciones_app),
                paleta = VALUES(paleta)
        ");
        $stmt->execute([$usuario_id, $tema, $notificaciones, $paleta]);
    } catch (PDOException $e) {
        if ($e->getCode() !== '42S22') {
            throw $e;
        }
        // Entorno sin la migración de paleta: guarda el resto y mantiene la paleta en sesión/cookie.
        $stmt = $pdo->prepare("
            INSERT INTO configuraciones_usuario (usuario_id, modo_tema, notificaciones_app)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE
                modo_tema = VALUES(modo_tema),
                notificaciones_app = VALUES(notificaciones_app)
        ");
        $stmt->execute([$usuario_id, $tema, $notificaciones]);
    }

    // Reflejar también en sesión y cookies (persisten tras cerrar sesión)
    $_SESSION['tema'] = $tema;
    $_SESSION['notificaciones'] = $notificaciones;
    $_SESSION['paleta'] = $paleta;
    $cookieOpts = [
        'expires' => time() + 31536000,
        'path' => '/',
        'samesite' => 'Lax',
    ];
    setcookie('tema', $tema, $cookieOpts);
    setcookie('paleta', $paleta, $cookieOpts);

    header("Location: preferencias.php?msg=guardado");
    exit;
} else {
    header("Location: preferencias.php");
    exit;
}
