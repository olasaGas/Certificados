<?php
/**
 * generar_pdf_certificado.php
 * Genera el PDF del certificado APROBADO usando solo FPDF
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/conexion.php';

if (!isset($_SESSION['id_usuario'], $_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    echo "ID de solicitud inválido.";
    exit;
}

// Traer todos los datos que necesitamos
$sql = "SELECT 
            s.*,
            u.nombre AS nombre_usuario,
            u.apellido,
            uc.legajo AS legajo_carrera,
            c.nombre_carrera,
            cert.id_certificado,
            cert.nombre_certificado,
            m.nombre_materia,
            f.nombre_facultad,
            un.nombre_universidad
        FROM solicitudes s
        INNER JOIN usuarios u          ON s.id_usuario = u.id_usuario
        INNER JOIN carreras c          ON s.id_carrera = c.id_carrera
        INNER JOIN certificados cert   ON s.id_certificado = cert.id_certificado
        LEFT JOIN materias m           ON s.id_materia = m.id_materia
        LEFT JOIN facultades f         ON c.id_facultad = f.id_facultad
        LEFT JOIN universidades un     ON f.id_universidad = un.id_universidad
        LEFT JOIN usuario_carreras uc  ON uc.id_usuario = s.id_usuario AND uc.id_carrera = s.id_carrera
        WHERE s.id_solicitud = :id
        LIMIT 1";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $id]);
$sol = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sol) {
    echo "Solicitud no encontrada.";
    exit;
}

// ================== CONFIG RUTA ==================
$baseDir = __DIR__ . '/../public/pdf/emitidos/';
if (!is_dir($baseDir)) {
    mkdir($baseDir, 0777, true);
}
$filename = 'certificado_' . $sol['id_solicitud'] . '.pdf';
$rutaFs   = $baseDir . $filename;                   // ruta en el disco
$rutaDb   = 'public/pdf/emitidos/' . $filename;     // ruta para guardar en BD

// ================== FPDF ==================
require_once __DIR__ . '/fpdf/fpdf.php';

$pdf = new FPDF('P','mm','A4');
$pdf->AddPage();
// ===== LOGOS =====
$logoCurs = __DIR__ . '/../public/img/logo_curs.jpg';
$logoMuni = __DIR__ . '/../public/img/logo_muni.jpg';

// Logo CURS izquierda
if (file_exists($logoCurs)) {
    $pdf->Image($logoCurs, 20, 10, 60); // (x, y, tamaño)
}

// Logo Municipalidad derecha
if (file_exists($logoMuni)) {
    $pdf->Image($logoMuni, 130, 10, 60);
}

$pdf->Ln(35); // espacio debajo de los logos

// ===== TÍTULO PRINCIPAL =====
$pdf->SetFont('Arial','B',18);
$pdf->Cell(0,10,utf8_decode('CERTIFICADO DE '),0,1,'C');

// Tipo dinámico
$tituloTipo = '';
switch ((int)$sol['id_certificado']) {
    case 1: $tituloTipo = 'EXAMEN'; break;
    case 2: $tituloTipo = 'CURSADA'; break;
    case 3: $tituloTipo = 'ALUMNO REGULAR'; break;
}

$pdf->SetFont('Arial','B',20);
$pdf->Cell(0,12,utf8_decode($tituloTipo),0,1,'C');
$pdf->Ln(10);

// ===== PÁRRAFO PRINCIPAL =====
$pdf->SetFont('Times','',12);
$pdf->SetLeftMargin(25);
$pdf->SetRightMargin(25);

// Texto principal
$pdf->SetFont('Times','',12);

$nombreCompleto = $sol['nombre_usuario'].' '.$sol['apellido'];
$legajo         = $sol['legajo_carrera'];
$carrera        = $sol['nombre_carrera'];
$materia        = $sol['nombre_materia'];
$facultad       = $sol['nombre_facultad'];
$universidad    = $sol['nombre_universidad'];
$tipoExamen     = $sol['tipo_examen']; // parcial / final
$esVirtual      = !empty($sol['es_virtual']);

$pdf->SetLeftMargin(25);
$pdf->SetRightMargin(25);

// Helper para escribir texto con partes en negrita
function writeBoldSegment(FPDF $pdf, $normalBefore, $bold, $normalAfter = '') {
    if ($normalBefore) {
        $pdf->SetFont('Times','',12);
        $pdf->Write(7, utf8_decode($normalBefore));
    }
    if ($bold !== '') {
        $pdf->SetFont('Times','B',12);
        $pdf->Write(7, utf8_decode($bold));
    }
    if ($normalAfter) {
        $pdf->SetFont('Times','',12);
        $pdf->Write(7, utf8_decode($normalAfter));
    }
}

// Párrafo 1 según tipo
if ($sol['id_certificado'] == 1) {
    // RENDÍ EXAMEN
    writeBoldSegment($pdf, 'Se certifica que ', $nombreCompleto);
    writeBoldSegment($pdf, ', legajo N.º ', $legajo);
    $textoTipo = ' ha rendido el examen ';
    $textoTipo .= ($tipoExamen === 'final') ? 'final ' : 'parcial ';
    writeBoldSegment($pdf, ', ', '');
    $pdf->SetFont('Times','',12);
    $pdf->Write(7, utf8_decode('ha rendido el examen ' . $tipoExamen . ' de la asignatura '));
    $pdf->SetFont('Times','B',12);
    $pdf->Write(7, utf8_decode($materia));
    $pdf->SetFont('Times','',12);
    $pdf->Write(7, utf8_decode(', correspondiente a la carrera '));
    $pdf->SetFont('Times','B',12);
    $pdf->Write(7, utf8_decode($carrera));
    $pdf->SetFont('Times','',12);
    $pdf->Write(7, utf8_decode(', en el Centro Universitario Regional Saladillo (CURS), dependiente de la '));
    $pdf->SetFont('Times','B',12);
    $pdf->Write(7, utf8_decode($facultad));
    $pdf->SetFont('Times','',12);
    $pdf->Write(7, utf8_decode(' de la '));
    $pdf->SetFont('Times','B',12);
    $pdf->Write(7, utf8_decode($universidad));
    $pdf->SetFont('Times','',12);
    if ($esVirtual) {
        $pdf->Write(7, utf8_decode(', de manera virtual.'));
    } else {
        $pdf->Write(7, utf8_decode('.'));
    }

} elseif ($sol['id_certificado'] == 2) {
    // ASISTÍ A CURSADA
    writeBoldSegment($pdf, 'Se certifica que ', $nombreCompleto);
    writeBoldSegment($pdf, ', legajo N.º ', $legajo);
    $pdf->SetFont('Times','',12);
    $pdf->Write(7, utf8_decode(' ha asistido a la cursada de la asignatura '));
    $pdf->SetFont('Times','B',12);
    $pdf->Write(7, utf8_decode($materia));
    $pdf->SetFont('Times','',12);
    $pdf->Write(7, utf8_decode(', correspondiente a la carrera '));
    $pdf->SetFont('Times','B',12);
    $pdf->Write(7, utf8_decode($carrera));
    $pdf->SetFont('Times','',12);
    $pdf->Write(7, utf8_decode(', en el Centro Universitario Regional Saladillo (CURS), dependiente de la '));
    $pdf->SetFont('Times','B',12);
    $pdf->Write(7, utf8_decode($facultad));
    $pdf->SetFont('Times','',12);
    $pdf->Write(7, utf8_decode(' de la '));
    $pdf->SetFont('Times','B',12);
    $pdf->Write(7, utf8_decode($universidad));
    $pdf->SetFont('Times','',12);
    if ($esVirtual) {
        $pdf->Write(7, utf8_decode(', de manera virtual.'));
    } else {
        $pdf->Write(7, utf8_decode('.'));
    }

} else {
    // CURSO COMO ALUMNO REGULAR
    writeBoldSegment($pdf, 'Se certifica que ', $nombreCompleto);
    writeBoldSegment($pdf, ', legajo N.º ', $legajo);
    $pdf->SetFont('Times','',12);
    $pdf->Write(7, utf8_decode(' se encuentra cursando como alumno/a regular la carrera '));
    $pdf->SetFont('Times','B',12);
    $pdf->Write(7, utf8_decode($carrera));
    $pdf->SetFont('Times','',12);
    $pdf->Write(7, utf8_decode(', en el Centro Universitario Regional Saladillo (CURS), dependiente de la '));
    $pdf->SetFont('Times','B',12);
    $pdf->Write(7, utf8_decode($facultad));
    $pdf->SetFont('Times','',12);
    $pdf->Write(7, utf8_decode(' de la '));
    $pdf->SetFont('Times','B',12);
    $pdf->Write(7, utf8_decode($universidad));
    $pdf->SetFont('Times','',12);
    if ($esVirtual) {
        $pdf->Write(7, utf8_decode(', de manera virtual.'));
    } else {
        $pdf->Write(7, utf8_decode('.'));
    }
}

$pdf->Ln(12);

// Párrafo 2
$pdf->SetFont('Times','',12);
$pdf->MultiCell(0,7,utf8_decode('Se extiende el presente certificado a los solos efectos de ser presentado ante quien corresponda.'),0,'J');
$pdf->Ln(10);

// Fecha en español
$fecha = $sol['fecha_certificado'] ?: date('Y-m-d');
$ts    = strtotime($fecha);
$dia   = date('d',$ts);
$anio  = date('Y',$ts);
$meses = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
$mes   = $meses[(int)date('m',$ts)-1];

$pdf->Cell(0,7,utf8_decode("En la ciudad de Saladillo, a los $dia días del mes de $mes del año $anio."),0,1,'L');
$pdf->Ln(25);

// Firma
$pdf->SetFont('Times','',12);
$pdf->Cell(0,7,utf8_decode('.................................................................'),0,1,'R');
$pdf->SetFont('Times','I',12);
$pdf->Cell(0,7,utf8_decode('Firma y sello'),0,1,'R');

// Guardar en disco
$pdf->Output('F', $rutaFs);

// Actualizar BD
$stmtUp = $pdo->prepare("UPDATE solicitudes 
        SET ruta_pdf_generado = :ruta
        WHERE id_solicitud = :id");
$stmtUp->execute([
    ':ruta' => $rutaDb,
    ':id'   => $id
]);

header("Location: ver_solicitud.php?id=".$id);
exit;
