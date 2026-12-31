<?php
session_start();
require_once __DIR__ . '/../../includes/tema.php';
require_once '../../conexion/conexion.php';
$usuario_id = $_SESSION['usuario_id'] ?? 1;
$tema = clase_tema($pdo);
?>
<!DOCTYPE html>
<html lang="es"<?= clase_paleta($pdo ?? null) ? ' class="paleta-verde"' : '' ?>>
<head>
<link rel="stylesheet" href="../../css/temas.css">
<link rel="stylesheet" href="../../css/base.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estadísticas</title>
    <link rel="icon" href="../../assets/img/Logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.css">
    <link rel="stylesheet" href="../../css/estadisticas.css">
    <link rel="stylesheet" href="../../css/componentes.css">
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
</head>
<body class="<?= htmlspecialchars($tema) ?>">
<div class="container">
    <div class="header">
        <div>
            <p class="folio">Expense Control · Análisis</p>
            <h1>Estadísticas de gastos</h1>
        </div>
        <a href="../dashboard.php" class="btn-volver-header">
            <i data-lucide="arrow-left"></i> Volver al dashboard
        </a>
    </div>

    <div class="filters">
        <span>Período:</span>
        <button class="filter-btn" onclick="changePeriod('semana', event)">Semana</button>
        <button class="filter-btn active" onclick="changePeriod('mes', event)">Mes</button>
        <button class="filter-btn" onclick="changePeriod('año', event)">Año</button>
    </div>

    <div class="stats-grid">
        <div class="stat-card total">
            <span>Total gastado</span>
            <div class="stat-value" id="totalAmount">$0</div>
        </div>
        <div class="stat-card average">
            <span>Promedio por categoría</span>
            <div class="stat-value" id="averageAmount">$0</div>
        </div>
        <div class="stat-card period">
            <span>Período actual</span>
            <div class="stat-value" id="currentPeriod">Mes</div>
        </div>
    </div>

    <div class="content-grid">
        <div class="chart-card chart-card-wide">
            <h2>Evolución del gasto</h2>
            <div class="chart-wrapper chart-wrapper-bar">
                <div id="timelineChart" class="apex-host"></div>
                <p class="empty-state" id="emptyTimelineChart" hidden>Sin gastos registrados en este período.</p>
            </div>
        </div>

        <div class="chart-card">
            <h2>Distribución por categoría</h2>
            <div class="chart-wrapper">
                <div id="expenseChart" class="apex-host"></div>
                <p class="empty-state" id="emptyCatChart" hidden>Sin gastos registrados en este período.</p>
            </div>
        </div>

        <div class="list-card">
            <h2>Detalle por categoría</h2>
            <div id="categoryList"></div>
        </div>

        <div class="chart-card">
            <h2>Distribución por método de pago</h2>
            <div class="chart-wrapper">
                <div id="paymentMethodChart" class="apex-host"></div>
                <p class="empty-state" id="emptyMethodChart" hidden>Sin gastos registrados en este período.</p>
            </div>
        </div>

        <div class="list-card">
            <h2>Detalle por método de pago</h2>
            <div id="paymentMethodList"></div>
        </div>
    </div>

    <div class="dashboard-button-wrapper">
        <a href="../dashboard.php" class="dashboard-btn">
            <i data-lucide="arrow-left"></i> Volver al dashboard
        </a>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/notyf@3/notyf.min.js"></script>
<script src="../../js/componentes.js"></script>
<script src="../../js/estadisticas.js"></script>
</body>
</html>
