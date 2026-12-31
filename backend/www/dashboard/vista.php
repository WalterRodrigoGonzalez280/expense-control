<?php
require_once __DIR__ . '/../includes/tema.php';
$paletaClase = clase_paleta(null);
?>
<!DOCTYPE html>
<html lang="es"<?= $paletaClase ? ' class="paleta-verde"' : '' ?>>
<head>
<link rel="stylesheet" href="../css/temas.css">
<link rel="stylesheet" href="../css/base.css">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar</title>
    <link rel="icon" href="../assets/img/Logo.png" type="image/png">
    <link rel="stylesheet" href="../css/vista.css">
    <link rel="stylesheet" href="../css/componentes.css">
</head>
<body class="<?= htmlspecialchars(clase_tema($pdo ?? null)) ?>">
    <div class="vista-barra">
        <div>
            <p class="folio">Expense Control · Edición</p>
            <h1>Editar registros</h1>
        </div>
        <a href="../dashboard/dashboard.php" class="btn-dashboard">
            <i data-lucide="arrow-left"></i> Volver al dashboard
        </a>
    </div>

    <section>
        <div class="cards-grid">
            <a href="usuario/editar_gastos.php" class="card editar-gastos">
                <div class="card-body">
                    <div class="card-title"><i data-lucide="pencil-line"></i> Editar gastos</div>
                    <div class="card-desc">Revisá, corregí o eliminá tus gastos: descripción, notas y montos.</div>
                </div>
            </a>
            <a href="usuario/editar_limites.php" class="card editar-limites">
                <div class="card-body">
                    <div class="card-title"><i data-lucide="sliders-horizontal"></i> Editar límites</div>
                    <div class="card-desc">Revisá y editá tus límites mensuales.</div>
                </div>
            </a>
            <a href="usuario/crud_categorias_usuario.php" class="card editar-categorias">
                <div class="card-body">
                    <div class="card-title"><i data-lucide="tags"></i> Editar categorías</div>
                    <div class="card-desc">Gestioná tus categorías personalizadas.</div>
                </div>
            </a>
        </div>
    </section>

    <script src="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js"></script>
    <script src="../js/componentes.js"></script>
</body>
</html>
