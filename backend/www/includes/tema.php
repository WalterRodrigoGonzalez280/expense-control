<?php
/**
 * Resuelve la paleta activa: session -> cookie -> DB -> default ("morada").
 */

function paleta_actual(?PDO $pdo = null): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $validas = ['morada', 'verde'];

    if (isset($_SESSION['paleta']) && in_array($_SESSION['paleta'], $validas, true)) {
        return $_SESSION['paleta'];
    }

    if (isset($_COOKIE['paleta']) && in_array($_COOKIE['paleta'], $validas, true)) {
        $_SESSION['paleta'] = $_COOKIE['paleta'];
        return $_SESSION['paleta'];
    }

    if ($pdo instanceof PDO && isset($_SESSION['usuario_id'])) {
        try {
            $stmt = $pdo->prepare("SELECT paleta FROM configuraciones_usuario WHERE usuario_id = ?");
            $stmt->execute([$_SESSION['usuario_id']]);
            $paleta = $stmt->fetchColumn();
            if (is_string($paleta) && in_array($paleta, $validas, true)) {
                $_SESSION['paleta'] = $paleta;
                return $paleta;
            }
        } catch (PDOException $e) {
            // Entorno sin la migración de paleta: se degrada a morada.
        }
    }

    return 'morada';
}

function clase_paleta(?PDO $pdo = null): string
{
    return paleta_actual($pdo) === 'verde' ? 'paleta-verde' : '';
}

/**
 * Resuelve el tema activo (claro | oscuro): session -> cookie -> DB -> default ("claro").
 */
function tema_actual(?PDO $pdo = null): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $validos = ['claro', 'oscuro'];

    if (isset($_SESSION['tema']) && in_array($_SESSION['tema'], $validos, true)) {
        return $_SESSION['tema'];
    }

    if (isset($_COOKIE['tema']) && in_array($_COOKIE['tema'], $validos, true)) {
        $_SESSION['tema'] = $_COOKIE['tema'];
        return $_SESSION['tema'];
    }

    if ($pdo instanceof PDO && isset($_SESSION['usuario_id'])) {
        try {
            $stmt = $pdo->prepare("SELECT modo_tema FROM configuraciones_usuario WHERE usuario_id = ?");
            $stmt->execute([$_SESSION['usuario_id']]);
            $tema = $stmt->fetchColumn();
            if (is_string($tema) && in_array($tema, $validos, true)) {
                $_SESSION['tema'] = $tema;
                return $tema;
            }
        } catch (PDOException $e) {
            // Entorno sin la tabla/columna: se degrada a claro.
        }
    }

    return 'claro';
}

function clase_tema(?PDO $pdo = null): string
{
    return tema_actual($pdo);
}
