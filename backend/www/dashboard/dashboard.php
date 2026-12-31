<?php
session_start();
require_once __DIR__ . '/../includes/tema.php';
require_once '../conexion/conexion.php';
require_once '../includes/catalogo.php';

if (!isset($_SESSION['logueado']) || $_SESSION['logueado'] !== true) {
    header("Location: ../login/login.php");
    exit;
}

$usuario_id = (int)$_SESSION['usuario_id'];
$usuario_nombre = "Usuario";
$rol_id = 2;
$usuario_foto = "../assets/img/usuario_default.png";

$stmt = $pdo->prepare("
    SELECT u.nombre, u.rol_id, u.foto_tipo, CRC32(u.foto) AS foto_crc, (u.foto IS NOT NULL) AS tiene_foto,
           c.modo_tema
    FROM usuarios u
    LEFT JOIN configuraciones_usuario c ON c.usuario_id = u.id
    WHERE u.id = ?
");
$stmt->execute([$usuario_id]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if ($usuario && isset($usuario['modo_tema']) && in_array($usuario['modo_tema'], ['claro', 'oscuro'], true)) {
    $_SESSION['tema'] = $usuario['modo_tema'];
}
$tema_actual = tema_actual($pdo);
paleta_actual($pdo);

if ($usuario) {
    if (!empty($usuario['nombre'])) {
        $usuario_nombre = $usuario['nombre'];
    }
    if (!empty($usuario['rol_id'])) {
        $rol_id = (int)$usuario['rol_id'];
    }
    if (!empty($usuario['tiene_foto']) && !empty($usuario['foto_tipo'])) {
        $usuario_foto = "perfil/foto.php?v=" . $usuario['foto_crc'];
    }
}

// Datos reales para el resumen del panel (solo rol usuario)
$mes_inicio = date('Y-m-01');
$mes_fin = date('Y-m-t');
$meses_es = [
    1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril',
    5 => 'mayo', 6 => 'junio', 7 => 'julio', 8 => 'agosto',
    9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre'
];
$nombre_mes_actual = $meses_es[(int)date('n')] . ' ' . date('Y');

$gasto_mes = 0.0;
$movimientos_mes = 0;
$top_categoria = '—';
$limite_activo = null;
$gasto_en_limite = 0.0;
$porcentaje_limite = 0;
$ultimos_gastos = [];
$categorias_drawer = [];
$metodos_drawer = [];

if ($rol_id !== 1) {
    try {
        $stmtMes = $pdo->prepare("
            SELECT COALESCE(SUM(monto), 0) AS total, COUNT(*) AS cantidad
            FROM gastos
            WHERE usuario_id = ? AND id_estado = 2 AND fecha_gasto BETWEEN ? AND ?
        ");
        $stmtMes->execute([$usuario_id, $mes_inicio, $mes_fin]);
        $rowMes = $stmtMes->fetch(PDO::FETCH_ASSOC);
        $gasto_mes = (float)($rowMes['total'] ?? 0);
        $movimientos_mes = (int)($rowMes['cantidad'] ?? 0);

        $stmtTop = $pdo->prepare("
            SELECT c.nombre_categoria, SUM(g.monto) AS total
            FROM gastos g
            INNER JOIN categorias c ON c.id_categoria = g.categoria_id
            WHERE g.usuario_id = ? AND g.id_estado = 2 AND g.fecha_gasto BETWEEN ? AND ?
            GROUP BY c.id_categoria, c.nombre_categoria
            ORDER BY total DESC
            LIMIT 1
        ");
        $stmtTop->execute([$usuario_id, $mes_inicio, $mes_fin]);
        $rowTop = $stmtTop->fetch(PDO::FETCH_ASSOC);
        if ($rowTop && !empty($rowTop['nombre_categoria'])) {
            $top_categoria = $rowTop['nombre_categoria'];
        }

        $stmtLim = $pdo->prepare("
            SELECT l.limite_monto, l.fecha_inicio, l.fecha_fin,
                   COALESCE((
                       SELECT SUM(g.monto)
                       FROM gastos g
                       WHERE g.usuario_id = l.usuario_id
                         AND g.id_estado = 2
                         AND g.fecha_gasto BETWEEN l.fecha_inicio AND l.fecha_fin
                   ), 0) AS total_en_periodo
            FROM limites_mensuales l
            WHERE l.usuario_id = ? AND l.activo = 1
            ORDER BY l.id_limite DESC
            LIMIT 1
        ");
        $stmtLim->execute([$usuario_id]);
        $rowLim = $stmtLim->fetch(PDO::FETCH_ASSOC);
        if ($rowLim && (float)$rowLim['limite_monto'] > 0) {
            $limite_activo = $rowLim;
            $gasto_en_limite = (float)$rowLim['total_en_periodo'];
            $porcentaje_limite = (int)round(($gasto_en_limite / (float)$rowLim['limite_monto']) * 100);
        }

        $stmtUlt = $pdo->prepare("
            SELECT g.descripcion, g.monto, g.fecha_gasto, c.nombre_categoria
            FROM gastos g
            INNER JOIN categorias c ON c.id_categoria = g.categoria_id
            WHERE g.usuario_id = ? AND g.id_estado = 2
            ORDER BY g.fecha_gasto DESC, g.id_gasto DESC
            LIMIT 5
        ");
        $stmtUlt->execute([$usuario_id]);
        $ultimos_gastos = $stmtUlt->fetchAll(PDO::FETCH_ASSOC);

        $stmtCats = $pdo->prepare("
            SELECT id_categoria, nombre_categoria, id_estado
            FROM categorias
            WHERE id_usuario = ? OR id_usuario = 1
            ORDER BY nombre_categoria ASC
        ");
        $stmtCats->execute([$usuario_id]);
        $categorias_drawer = array_values(array_filter(
            $stmtCats->fetchAll(PDO::FETCH_ASSOC),
            fn($cat) => !in_array((int)$cat['id_estado'], [5, 6], true)
        ));

        $metodos_drawer = catalogo_cacheado($pdo, 'metodos_pagos', "SELECT id_metodo, nombre_metodo FROM metodos_pagos");
    } catch (PDOException $e) {
        // Si alguna tabla/consulta falla, el panel sigue mostrando las acciones.
    }
}

$estado_clase = 'ok';
$estado_texto = 'En límite';
if ($porcentaje_limite >= 100) {
    $estado_clase = 'alerta';
    $estado_texto = 'Límite superado';
} elseif ($porcentaje_limite >= 75) {
    $estado_clase = 'aviso';
    $estado_texto = 'Cerca del límite';
}
$disponible_limite = $limite_activo ? ((float)$limite_activo['limite_monto'] - $gasto_en_limite) : 0;
?>

<!DOCTYPE html>
<html lang="es"<?= clase_paleta($pdo ?? null) ? ' class="paleta-verde"' : '' ?>>
<head>
<link rel="stylesheet" href="../css/temas.css">
<link rel="stylesheet" href="../css/base.css">
    <meta charset="UTF-8">
    <title>Expense Control · Dashboard</title>
    <link rel="icon" href="../assets/img/Logo.png" type="image/png" sizes="16x16">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.css">
    <link rel="stylesheet" href="../css/dashboard.css">
    <link rel="stylesheet" href="../css/cards.css">
    <link rel="stylesheet" href="../css/componentes.css">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body class="<?= htmlspecialchars($tema_actual) ?>">
<div class="contenedor-pagina">
  
    <nav class="barra-lateral" id="barraLateral">
       <div class="marca-lateral">
        <span class="marca-logo">
            <img src="../assets/img/Logo3.png" alt="Logo" class="logo-imagen">
        </span>
        <div class="texto-marca">Expense Control</div>
        </div>
        <hr class="separador-lateral">

        <ul class="lista-navegacion">
            <li class="item-navegacion activo">
                <a class="enlace-navegacion" href="dashboard.php" data-tooltip="Dashboard">
                    <i data-lucide="layout-dashboard"></i>
                    <span>Menú</span>
                </a>
            </li>
            <?php if ($rol_id === 1): ?>
                <li class="item-navegacion">
                    <a class="enlace-navegacion" href="admin/editar_usuarios.php" data-tooltip="Gestionar usuarios">
                        <i data-lucide="users"></i>
                        <span>Gestionar usuarios</span>
                    </a>
                </li>
                <li class="item-navegacion">
                    <a class="enlace-navegacion" href="admin/crud_categorias.php" data-tooltip="Gestionar categorías">
                        <i data-lucide="tags"></i>
                        <span>Gestionar categorías</span>
                    </a>
                </li>
            <?php else: ?>
                <li class="item-navegacion">
                    <a class="enlace-navegacion" href="usuario/resumen_gastos.php" data-tooltip="Mis gastos">
                        <i data-lucide="wallet"></i>
                        <span>Mis gastos</span>
                    </a>
                </li>
                <li class="item-navegacion">
                    <a class="enlace-navegacion" href="usuario/cargar_gastos.php" data-tooltip="Cargar gastos">
                        <i data-lucide="plus-circle"></i>
                        <span>Cargar gastos</span>
                    </a>
                </li>
                <li class="item-navegacion">
                    <a class="enlace-navegacion" href="usuario/editar_gastos.php" data-tooltip="Editar gastos">
                        <i data-lucide="pencil-line"></i>
                        <span>Editar gastos</span>
                    </a>
                </li>
                <li class="item-navegacion">
                    <a class="enlace-navegacion" href="usuario/limite_mensual.php" data-tooltip="Límite de gastos">
                        <i data-lucide="gauge"></i>
                        <span>Límite de gastos</span>
                    </a>
                </li>
                <li class="item-navegacion">
                    <a class="enlace-navegacion" href="usuario/editar_limites.php" data-tooltip="Editar límites">
                        <i data-lucide="sliders-horizontal"></i>
                        <span>Editar límites</span>
                    </a>
                </li>
                <li class="item-navegacion">
                    <a class="enlace-navegacion" href="usuario/crear_categorias.php" data-tooltip="Crear categorías">
                        <i data-lucide="folder-plus"></i>
                        <span>Crear categorías</span>
                    </a>
                </li>
                <li class="item-navegacion">
                    <a class="enlace-navegacion" href="usuario/crud_categorias_usuario.php" data-tooltip="Editar categorías">
                        <i data-lucide="tags"></i>
                        <span>Editar categorías</span>
                    </a>
                </li>
                <li class="item-navegacion">
                    <a class="enlace-navegacion" href="usuario/estadisticas.php" data-tooltip="Estadísticas">
                        <i data-lucide="pie-chart"></i>
                        <span>Estadísticas</span>
                    </a>
                </li>
            <?php endif; ?>
        </ul>
        <hr class="separador-lateral">
        <button class="boton-colapsar-lateral" id="botonColapsarLateral" type="button" aria-label="Contraer menú">
            <i data-lucide="chevron-left"></i>
        </button>
    </nav>
 
    <div class="contenedor-contenido" id="contenedorContenido">
  
        <nav class="barra-superior">
            <button class="boton-toggle-superior" id="botonToggleSuperior" type="button" aria-label="Abrir menú">
                <i data-lucide="menu"></i>
            </button>
            
            <ul class="navegacion-superior">
                <?php if ($rol_id !== 1): ?>
                <li class="item-superior">
                    <button type="button" class="btn-ec-primary" data-open-drawer="gasto">
                        <i data-lucide="plus"></i>
                        <span class="topbar-texto-btn">Nuevo gasto</span>
                    </button>
                </li>
                <?php endif; ?>

                <li class="item-superior dropdown">
                    <a class="enlace-superior" href="#" data-toggle="dropdown-alertas" aria-label="Notificaciones">
                        <i data-lucide="bell"></i>
                    </a>
                    <div class="menu-dropdown" id="dropdown-alertas"></div>
                </li>
               
                <div class="separador-superior"></div>
       
                <li class="item-superior dropdown">
                    <a class="info-usuario" href="#" data-toggle="dropdown-usuario">
                       <span class="nombre-usuario"><?= htmlspecialchars($usuario_nombre) ?></span>
                       <img class="avatar-usuario" src="<?= htmlspecialchars($usuario_foto) ?>" alt="Perfil">
                    </a>
                    <div class="menu-dropdown" id="dropdown-usuario">
                        <a class="item-dropdown" href="perfil/perfil.php">
                            <i data-lucide="user"></i>
                            Perfil
                        </a>
                        <a class="item-dropdown" href="preferencias/preferencias.php">
                            <i data-lucide="settings"></i>
                            Preferencias
                        </a>
                        <a class="item-dropdown" href="../index.html">
                            <i data-lucide="log-out"></i>
                            Cerrar sesión
                        </a>
                    </div>
                </li>
            </ul>
        </nav>

        <div class="contenido-principal">
        <?php if ($rol_id === 1): ?>
            <div class="placeholder-contenido">
                <div class="cabecera-dashboard">
                    <p class="folio">Panel general · Administración</p>
                    <h3>Panel de administración</h3>
                    <p class="bajada">Gestioná usuarios, categorías globales y la configuración del sistema.</p>
                </div>
                <?php include 'cards_admin.php'; ?>
            </div>
        <?php else: ?>
            <div class="placeholder-contenido">
                <div class="cabecera-dashboard">
                    <p class="folio">Panel general · <?= date('d/m/Y') ?></p>
                    <h2>Hola, <?= htmlspecialchars($usuario_nombre) ?></h2>
                    <h4>Resumen de tus gastos del mes y accesos directos a todas tus herramientas.</h4>
                </div>

                <section class="resumen-panel-grid" aria-label="Resumen mensual y últimos gastos">
                    <article class="kpi-tarjeta kpi-tarjeta-principal">
                        <div class="kpi-cabecera-mini">
                            <span class="kpi-etiqueta">
                                <i data-lucide="wallet"></i>
                                Gasto del mes
                            </span>
                            <span class="kpi-mes-badge"><?= htmlspecialchars($nombre_mes_actual) ?></span>
                        </div>

                        <div class="kpi-principal-cuerpo">
                            <div>
                                <p class="kpi-monto">$<?= number_format($gasto_mes, 0, ',', '.') ?></p>
                                <?php if ($limite_activo): ?>
                                    <p class="kpi-subtitulo">
                                        Límite activo: <strong>$<?= number_format((float)$limite_activo['limite_monto'], 0, ',', '.') ?></strong>
                                    </p>
                                    <span class="estado-pill <?= $estado_clase ?>">
                                        <?= $estado_texto ?>
                                        ·
                                        <?php if ($disponible_limite >= 0): ?>
                                            $<?= number_format($disponible_limite, 0, ',', '.') ?> disp.
                                        <?php else: ?>
                                            -$<?= number_format(abs($disponible_limite), 0, ',', '.') ?> exc.
                                        <?php endif; ?>
                                    </span>
                                <?php else: ?>
                                    <p class="kpi-subtitulo">Sin límite mensual activo configurado.</p>
                                <?php endif; ?>
                            </div>

                            <div class="kpi-gauge-wrap">
                                <?php if ($limite_activo): ?>
                                    <div id="gaugeLimite"
                                         data-porcentaje="<?= $porcentaje_limite ?>"
                                         data-estado="<?= $estado_clase ?>"></div>
                                <?php else: ?>
                                    <div class="kpi-sin-limite">
                                        <i data-lucide="gauge"></i>
                                        <span>Definí un tope para ver el medidor</span>
                                        <a href="usuario/limite_mensual.php">Configurar →</a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="kpi-meta-fila">
                            <div class="kpi-mini-dato">
                                <span>Movimientos del mes</span>
                                <strong><?= $movimientos_mes ?> <?= $movimientos_mes === 1 ? 'gasto' : 'gastos' ?></strong>
                            </div>
                            <div class="kpi-mini-dato">
                                <span>Categoría principal</span>
                                <strong><?= htmlspecialchars($top_categoria) ?></strong>
                            </div>
                        </div>
                    </article>

                    <article class="kpi-tarjeta">
                        <div class="kpi-cabecera-mini">
                            <span class="kpi-etiqueta">
                                <i data-lucide="receipt"></i>
                                Últimos movimientos
                            </span>
                            <span class="kpi-mes-badge"><?= count($ultimos_gastos) ?> recientes</span>
                        </div>

                        <?php if (!empty($ultimos_gastos)): ?>
                            <ul class="ultimos-lista">
                                <?php foreach ($ultimos_gastos as $g): ?>
                                    <li class="ultimos-item">
                                        <div class="ultimos-info">
                                            <span class="ultimos-desc"><?= htmlspecialchars($g['descripcion'] ?: $g['nombre_categoria']) ?></span>
                                            <span class="ultimos-meta"><?= htmlspecialchars($g['nombre_categoria']) ?> · <?= date('d/m/Y', strtotime($g['fecha_gasto'])) ?></span>
                                        </div>
                                        <span class="ultimos-monto">$<?= number_format((float)$g['monto'], 0, ',', '.') ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <div class="ultimos-vacio">
                                <i data-lucide="inbox"></i>
                                <span>Todavía no cargaste gastos.</span>
                                <button type="button" class="btn-ec-ghost" data-open-drawer="gasto">
                                    <i data-lucide="plus"></i> Cargar el primero
                                </button>
                            </div>
                        <?php endif; ?>

                        <div class="ultimos-pie">
                            <a href="usuario/resumen_gastos.php">Ver todos los gastos →</a>
                            <a href="usuario/estadisticas.php">Estadísticas</a>
                        </div>
                    </article>
                </section>

                <div class="seccion-titulo-linea">
                    <h3>Acciones rápidas</h3>
                    <span>Herramientas</span>
                </div>
                <?php include 'cards.php'; ?>
            </div>
        <?php endif; ?>
        </div>

        <footer class="footer">
            © 2025 Expense Control. Todos los derechos reservados.
        </footer>
    </div>
</div>

<?php if ($rol_id !== 1): ?>
<!-- Slide-over Drawer de carga rápida -->
<div class="drawer-overlay" id="drawerOverlay"></div>
<aside class="drawer-gasto" id="drawerGasto" aria-hidden="true" aria-labelledby="drawerGastoTitulo">
    <div class="drawer-cabecera">
        <div>
            <p class="folio">Carga rápida</p>
            <h3 id="drawerGastoTitulo">Nuevo gasto</h3>
        </div>
        <button type="button" class="drawer-cerrar" data-close-drawer aria-label="Cerrar panel">
            <i data-lucide="x"></i>
        </button>
    </div>

    <form id="formGastoRapido" class="drawer-form" action="usuario/validar_gastos.php" method="post">
        <div class="drawer-campo">
            <label for="drawer_monto">Monto ($)</label>
            <input type="text" id="drawer_monto" name="monto" class="drawer-monto" inputmode="decimal" placeholder="10,000.00" required>
        </div>

        <div class="drawer-campo">
            <label for="drawer_categoria">Categoría</label>
            <select id="drawer_categoria" name="categoria" required>
                <option value="">Selecciona una categoría</option>
                <?php foreach ($categorias_drawer as $cat): ?>
                    <option value="<?= (int)$cat['id_categoria'] ?>"><?= htmlspecialchars($cat['nombre_categoria']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="drawer-campo">
            <label for="drawer_fecha">Fecha</label>
            <input type="date" id="drawer_fecha" name="fecha_gasto" value="<?= date('Y-m-d') ?>" required>
        </div>

        <div class="drawer-campo">
            <label for="drawer_metodo">Método de pago</label>
            <select id="drawer_metodo" name="metodo_pago" required>
                <option value="">Selecciona un método</option>
                <?php foreach ($metodos_drawer as $met): ?>
                    <option value="<?= (int)$met['id_metodo'] ?>"><?= htmlspecialchars($met['nombre_metodo']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="drawer-campo">
            <label for="drawer_desc">Descripción</label>
            <input type="text" id="drawer_desc" name="descripcion" placeholder="Ej. Compra semanal">
        </div>

        <div class="drawer-campo">
            <label for="drawer_notas">Notas opcionales</label>
            <textarea id="drawer_notas" name="notas" rows="2" placeholder="Detalle adicional..."></textarea>
        </div>

        <div class="drawer-acciones">
            <button type="button" class="btn-ec-ghost" data-close-drawer>Cancelar</button>
            <button type="submit" class="btn-ec-primary">
                <i data-lucide="check"></i> Guardar gasto
            </button>
        </div>
    </form>
</aside>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/es.js"></script>
<script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script>
<?php if ($rol_id !== 1 && $limite_activo): ?>
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
<?php endif; ?>
<script src="../js/componentes.js"></script>
<script src="../js/dashboard.js"></script>
<script src="../js/barra_dash.js"></script>
<script src="../js/notificaciones.js"></script>
<?php if ($rol_id !== 1 && $limite_activo): ?>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('gaugeLimite');
    if (!el || typeof window.ApexCharts === 'undefined') return;
    const rawPct = parseInt(el.dataset.porcentaje || '0', 10);
    const visualPct = Math.max(0, Math.min(100, rawPct));
    const estado = el.dataset.estado || 'ok';
    const styles = getComputedStyle(document.body);
    const colorMap = {
        ok: styles.getPropertyValue('--ok').trim() || '#1f7a4c',
        aviso: styles.getPropertyValue('--aviso').trim() || '#b46b14',
        alerta: styles.getPropertyValue('--alerta').trim() || '#b9382c'
    };
    const trackColor = styles.getPropertyValue('--papel-alt').trim() || '#eceee8';
    const inkColor = styles.getPropertyValue('--tinta').trim() || '#161a17';
    const mutedColor = styles.getPropertyValue('--tinta-3').trim() || '#78827a';
    const fontTitulo = styles.getPropertyValue('--fuente-titulo').trim() || 'Fraunces, serif';
    const fontTexto = styles.getPropertyValue('--fuente-texto').trim() || 'Public Sans, sans-serif';

    const chart = new ApexCharts(el, {
        series: [visualPct],
        chart: {
            type: 'radialBar',
            height: 155,
            sparkline: { enabled: true },
            fontFamily: fontTexto
        },
        colors: [colorMap[estado] || colorMap.ok],
        plotOptions: {
            radialBar: {
                startAngle: -135,
                endAngle: 135,
                hollow: { size: '64%' },
                track: { background: trackColor, strokeWidth: '100%' },
                dataLabels: {
                    name: {
                        show: true,
                        offsetY: 22,
                        color: mutedColor,
                        fontSize: '10px',
                        fontWeight: 600
                    },
                    value: {
                        show: true,
                        offsetY: -10,
                        color: inkColor,
                        fontFamily: fontTitulo,
                        fontSize: '22px',
                        fontWeight: 600,
                        formatter: () => rawPct + '%'
                    }
                }
            }
        },
        stroke: { lineCap: 'round' },
        labels: ['DEL LÍMITE']
    });
    chart.render();
});
</script>
<?php endif; ?>
</body>
</html>
