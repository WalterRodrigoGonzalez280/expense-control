<?php
/**
 * Encola el envío de correo en un proceso CLI en segundo plano para no
 * bloquear la respuesta HTTP mientras se conversa con el servidor SMTP.
 */

function phpCliBinario(): ?string
{
    $candidatos = [];
    if (defined('PHP_BINARY') && PHP_BINARY !== '') {
        $candidatos[] = PHP_BINARY;
    }
    if (defined('PHP_BINDIR')) {
        $candidatos[] = PHP_BINDIR . '/php';
    }
    $candidatos[] = '/usr/local/bin/php';
    $candidatos[] = '/usr/bin/php';

    foreach ($candidatos as $bin) {
        if ($bin && @is_executable($bin) && stripos(basename($bin), 'php') === 0) {
            return $bin;
        }
    }
    return null;
}

function enviarTokenAsync(PDO $pdo, string $tipo, string $correo, string $token): bool
{
    if (!in_array($tipo, ['activacion', 'cambio'], true)) {
        return false;
    }

    // Verificación rápida de configuración: evita el costo de abrir SMTP.
    try {
        $stmt = $pdo->prepare("SELECT clave, valor FROM email_config WHERE activo = 1 AND clave IN ('MAIL_USERNAME', 'MAIL_PASSWORD')");
        $stmt->execute();
        $config = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
            $config[$fila['clave']] = $fila['valor'];
        }
        if (empty($config['MAIL_USERNAME']) || empty($config['MAIL_PASSWORD'])) {
            return false;
        }
    } catch (PDOException $e) {
        error_log("Error cargando configuración email: " . $e->getMessage());
        return false;
    }

    $bin = phpCliBinario();
    if (!$bin) {
        error_log("No se encontró binario PHP CLI para enviar correo en segundo plano");
        return false;
    }

    $script = realpath(__DIR__ . '/../registro/enviar_correo_bg.php');
    if (!$script) {
        return false;
    }

    $extra = trim((string)getenv('PHP_EXTRA_ARGS'));
    $cmd = escapeshellarg($bin);
    if ($extra !== '') {
        $cmd .= ' ' . $extra;
    }
    $cmd .= ' ' . escapeshellarg($script)
          . ' ' . escapeshellarg($tipo)
          . ' ' . escapeshellarg($correo)
          . ' ' . escapeshellarg($token);

    $comando = $cmd . ' > /dev/null 2>&1 &';

    if (function_exists('proc_open')) {
        $descriptores = [
            0 => ['file', '/dev/null', 'r'],
            1 => ['file', '/dev/null', 'w'],
            2 => ['file', '/dev/null', 'w'],
        ];
        $proceso = @proc_open('/bin/sh -c ' . escapeshellarg($comando), $descriptores, $tuberias, __DIR__);
        if (is_resource($proceso)) {
            @proc_close($proceso);
            return true;
        }
    }

    if (function_exists('exec')) {
        @exec($comando);
        return true;
    }

    error_log("No se pudo lanzar el envío de correo en segundo plano");
    return false;
}
