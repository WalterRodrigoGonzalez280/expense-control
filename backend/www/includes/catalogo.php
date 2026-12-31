<?php
/**
 * Cachea catálogos estáticos (roles, estados, métodos de pago, etc.).
 * Usa APCu si está disponible; si no, un archivo temporal con TTL.
 * La clave debe ser fija y el SQL no depender de datos del usuario.
 */
function catalogo_cacheado(PDO $pdo, string $clave, string $sql, int $ttl = 300): array
{
    static $memoria = [];
    if (isset($memoria[$clave])) {
        return $memoria[$clave];
    }

    if (function_exists('apcu_fetch')) {
        $exito = false;
        $datos = apcu_fetch('expensecontrol_cat_' . $clave, $exito);
        if ($exito && is_array($datos)) {
            return $memoria[$clave] = $datos;
        }
        $datos = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        apcu_store('expensecontrol_cat_' . $clave, $datos, $ttl);
        return $memoria[$clave] = $datos;
    }

    $directorio = rtrim(sys_get_temp_dir(), '/') . '/expensecontrol_cache';
    if (!is_dir($directorio)) {
        @mkdir($directorio, 0775, true);
    }
    $archivo = $directorio . '/' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $clave) . '.cache';

    if (is_file($archivo) && (time() - filemtime($archivo)) < $ttl) {
        $contenido = @file_get_contents($archivo);
        if ($contenido !== false) {
            $datos = @unserialize($contenido, ['allowed_classes' => false]);
            if (is_array($datos)) {
                return $memoria[$clave] = $datos;
            }
        }
    }

    $datos = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    $temporal = $archivo . '.' . getmypid() . '.tmp';
    if (@file_put_contents($temporal, serialize($datos), LOCK_EX) !== false) {
        @rename($temporal, $archivo);
    }
    return $memoria[$clave] = $datos;
}
