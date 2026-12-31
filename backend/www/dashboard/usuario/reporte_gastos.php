<?php
session_start();
require_once '../../conexion/conexion.php';
require_once '../../notificaciones/helpers.php'; 
require(__DIR__ . '/fpdf/fpdf.php');


if (!isset($_SESSION['usuario_id'])) {
    header("Location: ../../login/login.php");
    exit;
}

$usuario_id = $_SESSION['usuario_id'];

$category = $_GET['category'] ?? '';
$dateFrom = $_GET['date-from'] ?? '';
$dateTo = $_GET['date-to'] ?? '';
$search = $_GET['search'] ?? '';

$sql = "
    SELECT 
        g.monto, 
        g.fecha_gasto, 
        g.descripcion, 
        c.nombre_categoria
    FROM gastos g
    JOIN categorias c 
        ON g.categoria_id = c.id_categoria 
       AND (c.id_usuario = 1 OR c.id_usuario = g.usuario_id)
    WHERE g.usuario_id = ? AND g.id_estado = 2
";
$params = [$usuario_id];

if ($category) {
    $sql .= " AND g.categoria_id = ?";
    $params[] = $category;
}
if ($dateFrom) {
    $sql .= " AND g.fecha_gasto >= ?";
    $params[] = $dateFrom;
}
if ($dateTo) {
    $sql .= " AND g.fecha_gasto <= ?";
    $params[] = $dateTo;
}
if ($search) {
    $sql .= " AND g.descripcion LIKE ?";
    $params[] = "%$search%";
}

$sql .= " ORDER BY g.fecha_gasto DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$gastos = $stmt->fetchAll(PDO::FETCH_ASSOC);


class PDF extends FPDF {
   
    function Header() {
   
    $logo_path = '../../assets/img/Logo2.png';
  
    $headerHeight = 25;

    // Logo
    if (file_exists($logo_path)) {
        $this->Image($logo_path, 10, 10, 25); 
    }

   
    $this->SetFont('Arial','B',16);
    $this->SetY(10);
    $this->Cell(0, $headerHeight, mb_convert_encoding('Expense Control', 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');

    
    $this->SetLineWidth(0.5);
    $this->Line(10, 10 + $headerHeight, 200, 10 + $headerHeight);

   
    $this->Ln(10);
}

    function Footer() {
       
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->Cell(0,10,'Página '.$this->PageNo().'/{nb}',0,0,'C');
    }
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();

$pdf->SetFont('Arial','B',14);
$pdf->Cell(0,10,mb_convert_encoding('Reporte de Gastos', 'ISO-8859-1', 'UTF-8'),0,1,'C');
$pdf->Ln(2);


$pdf->SetFont('Arial','',12);
$fechaActual = date('d/m/Y H:i');
$pdf->Cell(0,8,mb_convert_encoding("Generado el: $fechaActual", 'ISO-8859-1', 'UTF-8'),0,1,'C');


if ($dateFrom || $dateTo) {
    $rango = "Período: " . ($dateFrom ? date('d/m/Y', strtotime($dateFrom)) : '---') . 
             " al " . ($dateTo ? date('d/m/Y', strtotime($dateTo)) : '---');
    $pdf->Cell(0,8,mb_convert_encoding($rango, 'ISO-8859-1', 'UTF-8'),0,1,'C');
}
$pdf->Ln(5);


$pdf->SetFont('Arial','B',12);
$pdf->Cell(35,10,mb_convert_encoding('Fecha', 'ISO-8859-1', 'UTF-8'),1);
$pdf->Cell(75,10,mb_convert_encoding('Descripción', 'ISO-8859-1', 'UTF-8'),1);
$pdf->Cell(50,10,mb_convert_encoding('Categoría', 'ISO-8859-1', 'UTF-8'),1);
$pdf->Cell(30,10,mb_convert_encoding('Monto', 'ISO-8859-1', 'UTF-8'),1);
$pdf->Ln();

$pdf->SetFont('Arial','',11);
$total = 0;
foreach ($gastos as $gasto) {
    $pdf->Cell(35,10,date('d/m/Y', strtotime($gasto['fecha_gasto'])),1);
    $pdf->Cell(75,10,mb_convert_encoding($gasto['descripcion'] ?? '-', 'ISO-8859-1', 'UTF-8'),1);
    $pdf->Cell(50,10,mb_convert_encoding($gasto['nombre_categoria'], 'ISO-8859-1', 'UTF-8'),1);
    $pdf->Cell(30,10,'$'.number_format($gasto['monto'],2,',','.'),1);
    $pdf->Ln();
    $total += $gasto['monto'];
}


$pdf->SetFont('Arial','B',12);
$pdf->Cell(160,10,mb_convert_encoding('TOTAL', 'ISO-8859-1', 'UTF-8'),1);
$pdf->Cell(30,10,'$'.number_format($total,2,',','.'),1);

$mensaje = "Tu reporte de gastos fue generado correctamente el " . date('d/m/Y H:i');
crearNotificacion($usuario_id, 'Reporte generado', $mensaje); 

$pdf->Output('D','reporte_gastos.pdf');
?>