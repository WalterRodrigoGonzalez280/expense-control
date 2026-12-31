<?php
session_start();
header('Content-Type: application/json');

require_once '../../conexion/conexion.php';
require_once __DIR__ . '/../../includes/tema.php';
$usuario_id = $_SESSION['usuario_id'] ?? 1;
$periodo = $_GET['periodo'] ?? 'mes';


$fecha_inicio = match($periodo) {
    'semana' => date('Y-m-d', strtotime('monday this week')),
    'mes'   => date('Y-m-01'),
    'año'   => date('Y-01-01'),
    default => date('Y-m-01'),
};
$fecha_fin = date('Y-m-d');

try {
    
    $stmt = $pdo->prepare("
        SELECT 'categoria' AS tipo, c.id_categoria AS id, c.nombre_categoria AS nombre, SUM(g.monto) AS total
        FROM categorias c
        JOIN gastos g
            ON c.id_categoria = g.categoria_id
        WHERE g.usuario_id = ?
          AND g.id_estado = 2
          AND g.fecha_gasto BETWEEN ? AND ?
        GROUP BY c.id_categoria, c.nombre_categoria
        UNION ALL
        SELECT 'metodo' AS tipo, m.id_metodo AS id, m.nombre_metodo AS nombre, SUM(g.monto) AS total
        FROM metodos_pagos m
        JOIN gastos g
            ON m.id_metodo = g.id_metodo
        WHERE g.usuario_id = ?
          AND g.id_estado = 2
          AND g.fecha_gasto BETWEEN ? AND ?
        GROUP BY m.id_metodo, m.nombre_metodo
        ORDER BY tipo, id
    ");
    $stmt->execute([$usuario_id, $fecha_inicio, $fecha_fin, $usuario_id, $fecha_inicio, $fecha_fin]);

    $categorias = [];
    $metodos = [];
    foreach ($stmt->fetchAll() as $fila) {
        if ($fila['tipo'] === 'categoria') {
            $categorias[] = [
                'id_categoria' => $fila['id'],
                'nombre_categoria' => $fila['nombre'],
                'total' => $fila['total'],
            ];
        } else {
            $metodos[] = [
                'id_metodo' => $fila['id'],
                'nombre_metodo' => $fila['nombre'],
                'total' => $fila['total'],
            ];
        }
    }

    $coloresCat = paleta_actual($pdo) === 'verde'
        ? ['#2d6a4f','#8c6d3f','#3c6e71','#b85d3b','#52796f','#6b705c','#486581','#a44a3f','#40916c','#7f5539']
        : ['#5b2c83','#2c5d87','#b85d3b','#3e7a62','#8c6d3f','#7a4988','#4a6b7c','#a84448','#5a7a42','#6b5b73'];
    foreach($categorias as $i => &$cat) {
        $cat['color'] = $coloresCat[$i % count($coloresCat)];
    }

    $total = array_sum(array_column($categorias, 'total'));
    $promedio_categoria = count($categorias) ? $total / count($categorias) : 0;

    
    $coloresMetodo = paleta_actual($pdo) === 'verde'
        ? ['#3c6e71','#b85d3b','#2d6a4f','#8c6d3f','#486581','#a44a3f','#52796f','#7f5539','#40916c','#6b705c']
        : ['#2c5d87','#8c6d3f','#5b2c83','#3e7a62','#a84448','#4a6b7c','#7a4988','#b85d3b','#5a7a42','#6b5b73'];
    foreach($metodos as $i => &$met) {
        $met['color'] = $coloresMetodo[$i % count($coloresMetodo)];
    }

    // Serie temporal para gráfico de barras interactivo (ApexCharts)
    $serie = [];
    if ($periodo === 'año') {
        $stmtSerie = $pdo->prepare("
            SELECT MONTH(fecha_gasto) AS clave, SUM(monto) AS total
            FROM gastos
            WHERE usuario_id = ? AND id_estado = 2 AND fecha_gasto BETWEEN ? AND ?
            GROUP BY MONTH(fecha_gasto)
            ORDER BY clave
        ");
        $stmtSerie->execute([$usuario_id, $fecha_inicio, $fecha_fin]);
        $porMes = [];
        foreach ($stmtSerie->fetchAll() as $r) {
            $porMes[(int)$r['clave']] = (float)$r['total'];
        }
        $mesesCortos = [1=>'Ene',2=>'Feb',3=>'Mar',4=>'Abr',5=>'May',6=>'Jun',7=>'Jul',8=>'Ago',9=>'Sep',10=>'Oct',11=>'Nov',12=>'Dic'];
        $mesActual = (int)date('n');
        for ($m = 1; $m <= $mesActual; $m++) {
            $serie[] = ['label' => $mesesCortos[$m], 'total' => $porMes[$m] ?? 0];
        }
    } else {
        $stmtSerie = $pdo->prepare("
            SELECT fecha_gasto AS clave, SUM(monto) AS total
            FROM gastos
            WHERE usuario_id = ? AND id_estado = 2 AND fecha_gasto BETWEEN ? AND ?
            GROUP BY fecha_gasto
            ORDER BY fecha_gasto
        ");
        $stmtSerie->execute([$usuario_id, $fecha_inicio, $fecha_fin]);
        $porDia = [];
        foreach ($stmtSerie->fetchAll() as $r) {
            $porDia[$r['clave']] = (float)$r['total'];
        }
        $diasCortos = ['Dom','Lun','Mar','Mié','Jue','Vie','Sáb'];
        $cursor = new DateTime($fecha_inicio);
        $fin = new DateTime($fecha_fin);
        while ($cursor <= $fin) {
            $iso = $cursor->format('Y-m-d');
            $lbl = $periodo === 'semana'
                ? $diasCortos[(int)$cursor->format('w')] . ' ' . $cursor->format('d')
                : $cursor->format('d/m');
            $serie[] = ['label' => $lbl, 'total' => $porDia[$iso] ?? 0];
            $cursor->modify('+1 day');
        }
    }

    echo json_encode([
        'total' => $total,
        'promedio_categoria' => $promedio_categoria,
        'categorias' => $categorias,
        'metodos' => $metodos,
        'serie' => $serie,
        'periodo' => $periodo
    ]);

} catch (PDOException $e) {
   
    echo json_encode([
        'error' => true,
        'mensaje' => $e->getMessage()
    ]);
}
