<?php

session_start();

require_once('../vendor/autoload.php');


use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

function aplicarEncabezadoInstitucional(
    Worksheet $hoja,
    string $subtitulo,
    string $ultimaColumna,
    string $rutaLogo
): void {

    $indiceUltimaColumna =
        Coordinate::columnIndexFromString(
            $ultimaColumna
        );

    $indiceFinTitulo = max(
        2,
        $indiceUltimaColumna - 1
    );

    $columnaFinTitulo =
        Coordinate::stringFromColumnIndex(
            $indiceFinTitulo
        );

    if (file_exists($rutaLogo)) {
        $logo = new Drawing();

        $logo->setName('Logo KDE');
        $logo->setDescription(
            'Logo institucional KDE'
        );

        $logo->setPath($rutaLogo);
        $logo->setHeight(58);
        $logo->setCoordinates('A1');
        $logo->setOffsetX(8);
        $logo->setOffsetY(4);
        $logo->setWorksheet($hoja);
    }

    $hoja->mergeCells(
        'B1:' . $columnaFinTitulo . '1'
    );

    $hoja->setCellValue(
        'B1',
        'BITÁCORA DE GESTIÓN AMBIENTAL'
    );

    $hoja->mergeCells(
        'B2:' . $columnaFinTitulo . '2'
    );

    $hoja->setCellValue(
        'B2',
        $subtitulo
    );

    $hoja->setCellValue(
        $ultimaColumna . '1',
        'EC-HSE-F-53'
    );

    $hoja->setCellValue(
        $ultimaColumna . '2',
        'REV-4 | ENE-2024'
    );

    $estiloTitulo = array(
        'font' => array(
            'bold' => true,
            'color' => array(
                'rgb' => 'FFFFFF'
            ),
            'size' => 14
        ),
        'fill' => array(
            'fillType' => Fill::FILL_SOLID,
            'startColor' => array(
                'rgb' => '002A5C'
            )
        ),
        'alignment' => array(
            'horizontal' =>
            Alignment::HORIZONTAL_CENTER,
            'vertical' =>
            Alignment::VERTICAL_CENTER
        ),
        'borders' => array(
            'allBorders' => array(
                'borderStyle' =>
                Border::BORDER_THIN,
                'color' => array(
                    'rgb' => '001F3F'
                )
            )
        )
    );

    $estiloSubtitulo = array(
        'font' => array(
            'bold' => true,
            'color' => array(
                'rgb' => 'FFFFFF'
            ),
            'size' => 11
        ),
        'fill' => array(
            'fillType' => Fill::FILL_SOLID,
            'startColor' => array(
                'rgb' => '212529'
            )
        ),
        'alignment' => array(
            'horizontal' =>
            Alignment::HORIZONTAL_CENTER,
            'vertical' =>
            Alignment::VERTICAL_CENTER,
            'wrapText' => true
        ),
        'borders' => array(
            'allBorders' => array(
                'borderStyle' =>
                Border::BORDER_THIN,
                'color' => array(
                    'rgb' => '001F3F'
                )
            )
        )
    );

    $hoja->getStyle(
        'B1:' . $columnaFinTitulo . '1'
    )->applyFromArray($estiloTitulo);

    $hoja->getStyle(
        'B2:' . $columnaFinTitulo . '2'
    )->applyFromArray($estiloSubtitulo);

    $hoja->getStyle(
        $ultimaColumna . '1:' .
            $ultimaColumna . '2'
    )->applyFromArray($estiloSubtitulo);

    $hoja->getRowDimension(1)
        ->setRowHeight(48);

    $hoja->getRowDimension(2)
        ->setRowHeight(28);

    $hoja->getColumnDimension('A')
        ->setWidth(17);

    $hoja->setShowGridLines(false);
}

function aplicarEncabezadoTabla(
    Worksheet $hoja,
    string $rango
): void {

    $hoja->getStyle($rango)->applyFromArray(
        array(
            'font' => array(
                'bold' => true,
                'color' => array(
                    'rgb' => 'FFFFFF'
                )
            ),
            'fill' => array(
                'fillType' =>
                Fill::FILL_SOLID,
                'startColor' => array(
                    'rgb' => '002A5C'
                )
            ),
            'alignment' => array(
                'horizontal' =>
                Alignment::HORIZONTAL_CENTER,
                'vertical' =>
                Alignment::VERTICAL_CENTER,
                'wrapText' => true
            ),
            'borders' => array(
                'allBorders' => array(
                    'borderStyle' =>
                    Border::BORDER_THIN,
                    'color' => array(
                        'rgb' => '001F3F'
                    )
                )
            )
        )
    );
}

function aplicarBordesDatos(
    Worksheet $hoja,
    string $rango
): void {

    $hoja->getStyle($rango)->applyFromArray(
        array(
            'alignment' => array(
                'vertical' =>
                Alignment::VERTICAL_CENTER
            ),
            'borders' => array(
                'allBorders' => array(
                    'borderStyle' =>
                    Border::BORDER_THIN,
                    'color' => array(
                        'rgb' => 'B7B7B7'
                    )
                )
            )
        )
    );
}


if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    http_response_code(401);
    exit('La sesión no es válida.');
}

$anio = filter_input(
    INPUT_POST,
    'anio',
    FILTER_VALIDATE_INT
);

$mes = filter_input(
    INPUT_POST,
    'mes',
    FILTER_VALIDATE_INT
);

$proyectoRecibido = $_POST['proyecto'] ?? '';

if (!$anio || $anio < 2024 || $anio > 2100) {
    http_response_code(400);
    exit('El año seleccionado no es válido.');
}

if ($mes === false || $mes < 0 || $mes > 12) {
    http_response_code(400);
    exit('El mes seleccionado no es válido.');
}

$idProyecto = null;

if ($proyectoRecibido !== '') {
    $idProyecto = filter_var(
        $proyectoRecibido,
        FILTER_VALIDATE_INT
    );

    if (!$idProyecto || $idProyecto <= 0) {
        http_response_code(400);
        exit('El proyecto seleccionado no es válido.');
    }
}

$_POST['anio'] = (string) $anio;
$_POST['mes'] = (string) $mes;
$_POST['proyecto'] = $idProyecto === null
    ? ''
    : (string) $idProyecto;

define(
    'CONSOLIDADO_HSE_RETORNAR_DATOS',
    true
);

$datosConsolidado = require(
    '../DATABASE/consolidado_hse.php'
);

if (
    !is_array($datosConsolidado) ||
    ($datosConsolidado['err'] ?? true)
) {
    http_response_code(500);

    exit($datosConsolidado['mensaje'] ??
        'No fue posible obtener los datos del consolidado.');
}

$filtrosConsolidado =
    $datosConsolidado['filtros'] ?? array();

$indicadoresConsolidado =
    $datosConsolidado['indicadores'] ?? array();

$totalRegistrosConsolidado = (int) (
    $datosConsolidado['total_registros'] ?? 0
);

$nombreMes = trim(
    (string) (
        $filtrosConsolidado['nombre_mes'] ??
        'TODO EL AÑO'
    )
);

$nombreProyecto = trim(
    (string) (
        $filtrosConsolidado['nombre_proyecto'] ??
        'TODOS LOS PROYECTOS'
    )
);

$libro = new Spreadsheet();
$hojaResumen = $libro->getActiveSheet();
$hojaResumen->setTitle('RESUMEN GENERAL');

$rutaLogo = __DIR__ . '/../IMAGE/kde.png';

if (file_exists($rutaLogo)) {
    $logo = new Drawing();

    $logo->setName('Logo KDE');
    $logo->setDescription(
        'Logo institucional KDE'
    );

    $logo->setPath($rutaLogo);
    $logo->setHeight(58);
    $logo->setCoordinates('A1');
    $logo->setOffsetX(8);
    $logo->setOffsetY(4);
    $logo->setWorksheet($hojaResumen);
}

$hojaResumen->mergeCells('B1:H1');
$hojaResumen->setCellValue(
    'B1',
    'BITÁCORA DE GESTIÓN AMBIENTAL'
);

$hojaResumen->mergeCells('B2:H2');
$hojaResumen->setCellValue(
    'B2',
    'CONSOLIDADO GENERAL HSE'
);

$hojaResumen->setCellValue(
    'I1',
    'EC-HSE-F-53'
);

$hojaResumen->setCellValue(
    'I2',
    'REV-4 | ENE-2024'
);

$hojaResumen->setCellValue(
    'A4',
    'AÑO'
);

$hojaResumen->setCellValue(
    'B4',
    $anio
);

$hojaResumen->setCellValue(
    'C4',
    'PERÍODO'
);

$hojaResumen->setCellValue(
    'D4',
    $nombreMes
);

$hojaResumen->setCellValue(
    'E4',
    'PROYECTO'
);

$hojaResumen->mergeCells('F4:I4');

$hojaResumen->setCellValue(
    'F4',
    $nombreProyecto
);

$estiloTitulo = array(
    'font' => array(
        'bold' => true,
        'color' => array(
            'rgb' => 'FFFFFF'
        ),
        'size' => 14
    ),
    'fill' => array(
        'fillType' => Fill::FILL_SOLID,
        'startColor' => array(
            'rgb' => '002A5C'
        )
    ),
    'alignment' => array(
        'horizontal' =>
        Alignment::HORIZONTAL_CENTER,
        'vertical' =>
        Alignment::VERTICAL_CENTER
    ),
    'borders' => array(
        'allBorders' => array(
            'borderStyle' =>
            Border::BORDER_THIN,
            'color' => array(
                'rgb' => '001F3F'
            )
        )
    )
);

$estiloSubtitulo = array(
    'font' => array(
        'bold' => true,
        'color' => array(
            'rgb' => 'FFFFFF'
        ),
        'size' => 12
    ),
    'fill' => array(
        'fillType' => Fill::FILL_SOLID,
        'startColor' => array(
            'rgb' => '212529'
        )
    ),
    'alignment' => array(
        'horizontal' =>
        Alignment::HORIZONTAL_CENTER,
        'vertical' =>
        Alignment::VERTICAL_CENTER
    ),
    'borders' => array(
        'allBorders' => array(
            'borderStyle' =>
            Border::BORDER_THIN,
            'color' => array(
                'rgb' => '001F3F'
            )
        )
    )
);

$estiloFiltros = array(
    'font' => array(
        'bold' => true
    ),
    'fill' => array(
        'fillType' => Fill::FILL_SOLID,
        'startColor' => array(
            'rgb' => 'D9EAF7'
        )
    ),
    'alignment' => array(
        'horizontal' =>
        Alignment::HORIZONTAL_CENTER,
        'vertical' =>
        Alignment::VERTICAL_CENTER
    ),
    'borders' => array(
        'allBorders' => array(
            'borderStyle' =>
            Border::BORDER_THIN,
            'color' => array(
                'rgb' => '808080'
            )
        )
    )
);

$hojaResumen->getStyle('B1:H1')
    ->applyFromArray($estiloTitulo);

$hojaResumen->getStyle('B2:H2')
    ->applyFromArray($estiloSubtitulo);

$hojaResumen->getStyle('I1:I2')
    ->applyFromArray($estiloSubtitulo);

$hojaResumen->getStyle('A4:I4')
    ->applyFromArray($estiloFiltros);

$hojaResumen->getStyle('B4')
    ->getFont()
    ->setBold(false);

$hojaResumen->getStyle('D4')
    ->getFont()
    ->setBold(false);

$hojaResumen->getStyle('F4:I4')
    ->getAlignment()
    ->setWrapText(true);

$hojaResumen->getRowDimension(1)
    ->setRowHeight(48);

$hojaResumen->getRowDimension(2)
    ->setRowHeight(28);

$hojaResumen->getRowDimension(4)
    ->setRowHeight(28);

$hojaResumen->getColumnDimension('A')
    ->setWidth(17);

$hojaResumen->getColumnDimension('B')
    ->setWidth(14);

$hojaResumen->getColumnDimension('C')
    ->setWidth(17);

$hojaResumen->getColumnDimension('D')
    ->setWidth(22);

$hojaResumen->getColumnDimension('E')
    ->setWidth(17);

$hojaResumen->getColumnDimension('F')
    ->setWidth(24);

$hojaResumen->getColumnDimension('G')
    ->setWidth(22);

$hojaResumen->setShowGridLines(false);

$filaEncabezadoResumen = 6;

$encabezadosResumen = array(
    'INDICADOR',
    'REGISTROS',
    'KILOGRAMOS (kg)',
    'TONELADAS (ton)',
    'METROS CÚBICOS (m³)',
    'LITROS (L)',
    'GALONES (gal)',
    'ENERGÍA (kWh)',
    'ESTADO'
);

$hojaResumen->fromArray(
    $encabezadosResumen,
    null,
    'A' . $filaEncabezadoResumen
);

aplicarEncabezadoTabla(
    $hojaResumen,
    'A6:I6'
);

$hojaResumen->getRowDimension(6)
    ->setRowHeight(38);

$filasIndicadores = array(
    array(
        'Residuos peligrosos',
        0,
        0,
        0,
        'NO APLICA',
        0,
        0,
        'NO APLICA',
        'PENDIENTE'
    ),
    array(
        'Residuos no peligrosos',
        0,
        0,
        0,
        'NO APLICA',
        0,
        0,
        'NO APLICA',
        'PENDIENTE'
    ),
    array(
        'Agua Sedes',
        0,
        'NO APLICA',
        'NO APLICA',
        0,
        0,
        'NO APLICA',
        'NO APLICA',
        'PENDIENTE'
    ),
    array(
        'Agua Perforación',
        0,
        'NO APLICA',
        'NO APLICA',
        0,
        0,
        'NO APLICA',
        'NO APLICA',
        'PENDIENTE'
    ),
    array(
        'Energía',
        0,
        'NO APLICA',
        'NO APLICA',
        'NO APLICA',
        'NO APLICA',
        'NO APLICA',
        0,
        'PENDIENTE'
    ),
    array(
        'Aditivos',
        0,
        0,
        'NO APLICA',
        'NO APLICA',
        0,
        'NO APLICA',
        'NO APLICA',
        'PENDIENTE'
    ),
    array(
        'Combustible',
        0,
        'NO APLICA',
        'NO APLICA',
        'NO APLICA',
        0,
        0,
        'NO APLICA',
        'PENDIENTE'
    )
);

$filaInicialIndicadores = 7;

$hojaResumen->fromArray(
    $filasIndicadores,
    null,
    'A' . $filaInicialIndicadores
);

$filaFinalIndicadores =
    $filaInicialIndicadores +
    count($filasIndicadores) -
    1;

aplicarBordesDatos(
    $hojaResumen,
    'A7:I' . $filaFinalIndicadores
);

$filaTotalGeneral =
    $filaFinalIndicadores + 1;

$hojaResumen->setCellValue(
    'A' . $filaTotalGeneral,
    'TOTAL GENERAL DE REGISTROS'
);

$hojaResumen->setCellValue(
    'B' . $filaTotalGeneral,
    0
);

$hojaResumen->mergeCells(
    'C' . $filaTotalGeneral .
        ':I' . $filaTotalGeneral
);

$hojaResumen->setCellValue(
    'C' . $filaTotalGeneral,
    'Las cantidades se mantienen separadas por unidad de medida.'
);

$hojaResumen->getStyle(
    'A' . $filaTotalGeneral .
        ':I' . $filaTotalGeneral
)->applyFromArray(
    array(
        'font' => array(
            'bold' => true
        ),
        'fill' => array(
            'fillType' =>
            Fill::FILL_SOLID,
            'startColor' => array(
                'rgb' => 'D9EAF7'
            )
        ),
        'alignment' => array(
            'horizontal' =>
            Alignment::HORIZONTAL_CENTER,
            'vertical' =>
            Alignment::VERTICAL_CENTER,
            'wrapText' => true
        ),
        'borders' => array(
            'allBorders' => array(
                'borderStyle' =>
                Border::BORDER_THIN,
                'color' => array(
                    'rgb' => '808080'
                )
            )
        )
    )
);

$hojaResumen->getStyle(
    'B7:B' . $filaTotalGeneral
)->getNumberFormat()
    ->setFormatCode('#,##0');

$hojaResumen->getStyle(
    'C7:H' . $filaFinalIndicadores
)->getNumberFormat()
    ->setFormatCode('#,##0.00');

$hojaResumen->getStyle(
    'B7:I' . $filaTotalGeneral
)->getAlignment()
    ->setHorizontal(
        Alignment::HORIZONTAL_CENTER
    );

$hojaResumen->getColumnDimension('A')
    ->setWidth(31);

$hojaResumen->getColumnDimension('B')
    ->setWidth(14);

$hojaResumen->getColumnDimension('C')
    ->setWidth(20);

$hojaResumen->getColumnDimension('D')
    ->setWidth(19);

$hojaResumen->getColumnDimension('E')
    ->setWidth(22);

$hojaResumen->getColumnDimension('F')
    ->setWidth(18);

$hojaResumen->getColumnDimension('G')
    ->setWidth(19);

$hojaResumen->getColumnDimension('H')
    ->setWidth(19);

$hojaResumen->getColumnDimension('I')
    ->setWidth(20);

$hojaResumen->freezePane('A7');

$hojaResumen->setAutoFilter(
    'A6:I' . $filaFinalIndicadores
);

$hojaResumen->getPageSetup()
    ->setOrientation(
        \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE
    );

$hojaResumen->getPageSetup()
    ->setFitToWidth(1);

$hojaResumen->getPageSetup()
    ->setFitToHeight(0);

$hojaResumen->getPageMargins()
    ->setTop(0.4);

$hojaResumen->getPageMargins()
    ->setBottom(0.4);

$hojaResumen->getPageMargins()
    ->setLeft(0.3);

$hojaResumen->getPageMargins()
    ->setRight(0.3);

$residuosPeligrosos =
    $indicadoresConsolidado['residuos_peligrosos'] ??
    array();

$residuosNoPeligrosos =
    $indicadoresConsolidado['residuos_no_peligrosos'] ??
    array();

$aguaSedes =
    $indicadoresConsolidado['agua_sedes'] ??
    array();

$aguaPozos =
    $indicadoresConsolidado['agua_pozos'] ??
    array();

$energia =
    $indicadoresConsolidado['energia'] ??
    array();

$aditivos =
    $indicadoresConsolidado['aditivos'] ??
    array();

$combustible =
    $indicadoresConsolidado['combustible'] ??
    array();

$cantidadIndicador = function (array $indicador): int {
    return (int) (
        $indicador['cantidad'] ?? 0
    );
};

$totalIndicador = function (
    array $indicador,
    string $campo
): float {
    return (float) (
        $indicador['totales'][$campo] ?? 0
    );
};

$estadoIndicador = function (
    array $indicador
): string {
    return (
        (int) ($indicador['cantidad'] ?? 0)
    ) > 0
        ? 'CON INFORMACIÓN'
        : 'SIN REGISTROS';
};

$hojaResumen->setCellValue(
    'B7',
    $cantidadIndicador($residuosPeligrosos)
);

$hojaResumen->setCellValue(
    'C7',
    $totalIndicador(
        $residuosPeligrosos,
        'kilogramos'
    )
);

$hojaResumen->setCellValue(
    'D7',
    $totalIndicador(
        $residuosPeligrosos,
        'toneladas'
    )
);

$hojaResumen->setCellValue('E7', 'NO APLICA');

$hojaResumen->setCellValue(
    'F7',
    $totalIndicador(
        $residuosPeligrosos,
        'litros'
    )
);

$hojaResumen->setCellValue(
    'G7',
    $totalIndicador(
        $residuosPeligrosos,
        'galones'
    )
);

$hojaResumen->setCellValue('H7', 'NO APLICA');

$hojaResumen->setCellValue(
    'I7',
    $estadoIndicador($residuosPeligrosos)
);


$hojaResumen->setCellValue(
    'B8',
    $cantidadIndicador($residuosNoPeligrosos)
);

$hojaResumen->setCellValue(
    'C8',
    $totalIndicador(
        $residuosNoPeligrosos,
        'kilogramos'
    )
);

$hojaResumen->setCellValue(
    'D8',
    $totalIndicador(
        $residuosNoPeligrosos,
        'toneladas'
    )
);

$hojaResumen->setCellValue('E8', 'NO APLICA');

$hojaResumen->setCellValue(
    'F8',
    $totalIndicador(
        $residuosNoPeligrosos,
        'litros'
    )
);

$hojaResumen->setCellValue(
    'G8',
    $totalIndicador(
        $residuosNoPeligrosos,
        'galones'
    )
);

$hojaResumen->setCellValue('H8', 'NO APLICA');

$hojaResumen->setCellValue(
    'I8',
    $estadoIndicador($residuosNoPeligrosos)
);


$hojaResumen->setCellValue(
    'B9',
    $cantidadIndicador($aguaSedes)
);

$hojaResumen->setCellValue('C9', 'NO APLICA');
$hojaResumen->setCellValue('D9', 'NO APLICA');

$hojaResumen->setCellValue(
    'E9',
    $totalIndicador(
        $aguaSedes,
        'metros_cubicos'
    )
);

$hojaResumen->setCellValue(
    'F9',
    $totalIndicador(
        $aguaSedes,
        'litros'
    )
);

$hojaResumen->setCellValue('G9', 'NO APLICA');
$hojaResumen->setCellValue('H9', 'NO APLICA');

$hojaResumen->setCellValue(
    'I9',
    $estadoIndicador($aguaSedes)
);


$hojaResumen->setCellValue(
    'B10',
    $cantidadIndicador($aguaPozos)
);

$hojaResumen->setCellValue('C10', 'NO APLICA');
$hojaResumen->setCellValue('D10', 'NO APLICA');

$hojaResumen->setCellValue(
    'E10',
    $totalIndicador(
        $aguaPozos,
        'metros_cubicos'
    )
);

$hojaResumen->setCellValue(
    'F10',
    $totalIndicador(
        $aguaPozos,
        'litros'
    )
);

$hojaResumen->setCellValue('G10', 'NO APLICA');
$hojaResumen->setCellValue('H10', 'NO APLICA');

$hojaResumen->setCellValue(
    'I10',
    $estadoIndicador($aguaPozos)
);


$hojaResumen->setCellValue(
    'B11',
    $cantidadIndicador($energia)
);

$hojaResumen->setCellValue('C11', 'NO APLICA');
$hojaResumen->setCellValue('D11', 'NO APLICA');
$hojaResumen->setCellValue('E11', 'NO APLICA');
$hojaResumen->setCellValue('F11', 'NO APLICA');
$hojaResumen->setCellValue('G11', 'NO APLICA');

$hojaResumen->setCellValue(
    'H11',
    $totalIndicador(
        $energia,
        'kwh'
    )
);

$hojaResumen->setCellValue(
    'I11',
    $estadoIndicador($energia)
);


$hojaResumen->setCellValue(
    'B12',
    $cantidadIndicador($aditivos)
);

$hojaResumen->setCellValue(
    'C12',
    $totalIndicador(
        $aditivos,
        'kilogramos'
    )
);

$hojaResumen->setCellValue('D12', 'NO APLICA');
$hojaResumen->setCellValue('E12', 'NO APLICA');

$hojaResumen->setCellValue(
    'F12',
    $totalIndicador(
        $aditivos,
        'litros'
    )
);

$hojaResumen->setCellValue('G12', 'NO APLICA');
$hojaResumen->setCellValue('H12', 'NO APLICA');

$hojaResumen->setCellValue(
    'I12',
    $estadoIndicador($aditivos)
);


$hojaResumen->setCellValue(
    'B13',
    $cantidadIndicador($combustible)
);

$hojaResumen->setCellValue('C13', 'NO APLICA');
$hojaResumen->setCellValue('D13', 'NO APLICA');
$hojaResumen->setCellValue('E13', 'NO APLICA');

$hojaResumen->setCellValue(
    'F13',
    $totalIndicador(
        $combustible,
        'litros'
    )
);

$hojaResumen->setCellValue(
    'G13',
    $totalIndicador(
        $combustible,
        'galones'
    )
);

$hojaResumen->setCellValue('H13', 'NO APLICA');

$hojaResumen->setCellValue(
    'I13',
    $estadoIndicador($combustible)
);

$hojaResumen->setCellValue(
    'B' . $filaTotalGeneral,
    $totalRegistrosConsolidado
);

for ($fila = 7; $fila <= 13; $fila++) {

    $estado = $hojaResumen
        ->getCell('I' . $fila)
        ->getValue();

    $colorEstado = $estado === 'CON INFORMACIÓN'
        ? 'C6EFCE'
        : 'E7E6E6';

    $colorTexto = $estado === 'CON INFORMACIÓN'
        ? '006100'
        : '595959';

    $hojaResumen->getStyle(
        'I' . $fila
    )->applyFromArray(
        array(
            'font' => array(
                'bold' => true,
                'color' => array(
                    'rgb' => $colorTexto
                )
            ),
            'fill' => array(
                'fillType' =>
                Fill::FILL_SOLID,
                'startColor' => array(
                    'rgb' => $colorEstado
                )
            ),
            'alignment' => array(
                'horizontal' =>
                Alignment::HORIZONTAL_CENTER,
                'vertical' =>
                Alignment::VERTICAL_CENTER,
                'wrapText' => true
            )
        )
    );
}

$hojaResumen->getStyle(
    'A7:I' . $filaFinalIndicadores
)->getAlignment()
    ->setVertical(
        Alignment::VERTICAL_CENTER
    );

$hojaResumen->getStyle(
    'C7:H' . $filaFinalIndicadores
)->getAlignment()
    ->setWrapText(true);

$hojaResumen->getStyle(
    'C7:H' . $filaFinalIndicadores
)->getFont()
    ->setSize(10);

for ($fila = 7; $fila <= 13; $fila++) {
    $hojaResumen->getRowDimension($fila)
        ->setRowHeight(28);
}

/*
 * Hoja: Residuos Peligrosos.
 */
$hojaResiduosPeligrosos = $libro->createSheet();

$hojaResiduosPeligrosos->setTitle(
    'RES. PELIGROSOS'
);

aplicarEncabezadoInstitucional(
    $hojaResiduosPeligrosos,
    'BITÁCORA DE CONTROL DE RESIDUOS PELIGROSOS Y/O ESPECIALES',
    'Q',
    $rutaLogo
);

/*
 * Filtros utilizados.
 */
$hojaResiduosPeligrosos->setCellValue(
    'A4',
    'AÑO'
);

$hojaResiduosPeligrosos->setCellValue(
    'B4',
    $anio
);

$hojaResiduosPeligrosos->setCellValue(
    'C4',
    'PERÍODO'
);

$hojaResiduosPeligrosos->setCellValue(
    'D4',
    $nombreMes
);

$hojaResiduosPeligrosos->setCellValue(
    'E4',
    'PROYECTO'
);

$hojaResiduosPeligrosos->mergeCells(
    'F4:Q4'
);

$hojaResiduosPeligrosos->setCellValue(
    'F4',
    $nombreProyecto
);

$hojaResiduosPeligrosos->getStyle(
    'A4:Q4'
)->applyFromArray($estiloFiltros);

$hojaResiduosPeligrosos->getStyle(
    'B4'
)->getFont()->setBold(false);

$hojaResiduosPeligrosos->getStyle(
    'D4'
)->getFont()->setBold(false);

$hojaResiduosPeligrosos->getStyle(
    'F4:Q4'
)->getFont()->setBold(false);

/*
 * Encabezados de la tabla.
 */
$encabezadosResiduosPeligrosos = array(
    'N°',
    'FECHA DE ENTREGA',
    'MES',
    'CÓDIGO (AM 142)',
    'DESCRIPCIÓN DEL RESIDUO',
    'CANTIDAD (KG)',
    'CANTIDAD (TON.)',
    'CANTIDAD (LITROS)',
    'CANTIDAD (GALONES)',
    'PLATAFORMA',
    'MÁQUINA',
    'CRETIB',
    'CLASIFICACIÓN RHOMB',
    'EMPRESA GESTORA',
    'N° MANIFIESTO',
    'ENTREGADO POR',
    'PROYECTO'
);

$filaEncabezadoResiduosPeligrosos = 6;

$hojaResiduosPeligrosos->fromArray(
    $encabezadosResiduosPeligrosos,
    null,
    'A' . $filaEncabezadoResiduosPeligrosos
);

aplicarEncabezadoTabla(
    $hojaResiduosPeligrosos,
    'A6:Q6'
);
$registrosResiduosPeligrosos =
    $residuosPeligrosos['registros'] ??
    array();

$filaResiduosPeligrosos = 7;
$numeroResiduoPeligroso = 1;

foreach (
    $registrosResiduosPeligrosos
    as $registro
) {
    $hojaResiduosPeligrosos->setCellValue(
        'A' . $filaResiduosPeligrosos,
        $numeroResiduoPeligroso
    );

    $hojaResiduosPeligrosos->setCellValue(
        'B' . $filaResiduosPeligrosos,
        $registro['fecha_entrega'] ?? ''
    );

    $hojaResiduosPeligrosos->setCellValue(
        'C' . $filaResiduosPeligrosos,
        $registro['mes'] ?? ''
    );

    $hojaResiduosPeligrosos->setCellValueExplicit(
        'D' . $filaResiduosPeligrosos,
        (string) ($registro['codigo'] ?? ''),
        DataType::TYPE_STRING
    );


    $hojaResiduosPeligrosos->setCellValue(
        'E' . $filaResiduosPeligrosos,
        $registro['descripcion_residuo'] ?? ''
    );

    $hojaResiduosPeligrosos->setCellValue(
        'F' . $filaResiduosPeligrosos,
        (float) ($registro['kilogramos'] ?? 0)
    );

    $hojaResiduosPeligrosos->setCellValue(
        'G' . $filaResiduosPeligrosos,
        (float) ($registro['toneladas'] ?? 0)
    );

    $hojaResiduosPeligrosos->setCellValue(
        'H' . $filaResiduosPeligrosos,
        (float) ($registro['litros'] ?? 0)
    );

    $hojaResiduosPeligrosos->setCellValue(
        'I' . $filaResiduosPeligrosos,
        (float) ($registro['galones'] ?? 0)
    );

    $hojaResiduosPeligrosos->setCellValue(
        'J' . $filaResiduosPeligrosos,
        $registro['plataforma'] ?? ''
    );

    $hojaResiduosPeligrosos->setCellValue(
        'K' . $filaResiduosPeligrosos,
        $registro['maquina'] ?? ''
    );

    $hojaResiduosPeligrosos->setCellValue(
        'L' . $filaResiduosPeligrosos,
        $registro['cretib'] ?? ''
    );

    $hojaResiduosPeligrosos->setCellValue(
        'M' . $filaResiduosPeligrosos,
        $registro['clasificacion_rhomb'] ??
            'SIN REGISTRAR'
    );

    $hojaResiduosPeligrosos->setCellValue(
        'N' . $filaResiduosPeligrosos,
        $registro['gestor'] ?? ''
    );

    $hojaResiduosPeligrosos->setCellValueExplicit(
        'O' . $filaResiduosPeligrosos,
        (string) ($registro['manifiesto'] ?? ''),
        DataType::TYPE_STRING
    );

    $hojaResiduosPeligrosos->setCellValue(
        'P' . $filaResiduosPeligrosos,
        $registro['responsable'] ?? ''
    );

    $hojaResiduosPeligrosos->setCellValue(
        'Q' . $filaResiduosPeligrosos,
        $registro['proyecto'] ?? ''
    );

    $filaResiduosPeligrosos++;
    $numeroResiduoPeligroso++;
}
$filaTotalResiduosPeligrosos =
    $filaResiduosPeligrosos;

$hojaResiduosPeligrosos->mergeCells(
    'A' . $filaTotalResiduosPeligrosos .
        ':E' . $filaTotalResiduosPeligrosos
);

$hojaResiduosPeligrosos->setCellValue(
    'A' . $filaTotalResiduosPeligrosos,
    'TOTAL'
);

$hojaResiduosPeligrosos->setCellValue(
    'F' . $filaTotalResiduosPeligrosos,
    $totalIndicador(
        $residuosPeligrosos,
        'kilogramos'
    )
);

$hojaResiduosPeligrosos->setCellValue(
    'G' . $filaTotalResiduosPeligrosos,
    $totalIndicador(
        $residuosPeligrosos,
        'toneladas'
    )
);

$hojaResiduosPeligrosos->setCellValue(
    'H' . $filaTotalResiduosPeligrosos,
    $totalIndicador(
        $residuosPeligrosos,
        'litros'
    )
);

$hojaResiduosPeligrosos->setCellValue(
    'I' . $filaTotalResiduosPeligrosos,
    $totalIndicador(
        $residuosPeligrosos,
        'galones'
    )
);

$hojaResiduosPeligrosos->mergeCells(
    'J' . $filaTotalResiduosPeligrosos .
        ':Q' . $filaTotalResiduosPeligrosos
);

$hojaResiduosPeligrosos->setCellValue(
    'J' . $filaTotalResiduosPeligrosos,
    'REGISTROS: ' .
        count($registrosResiduosPeligrosos)
);
if ($filaResiduosPeligrosos > 7) {
    aplicarBordesDatos(
        $hojaResiduosPeligrosos,
        'A7:Q' .
            ($filaResiduosPeligrosos - 1)
    );
}

$hojaResiduosPeligrosos->getStyle(
    'A' . $filaTotalResiduosPeligrosos .
        ':Q' . $filaTotalResiduosPeligrosos
)->applyFromArray(
    array(
        'font' => array(
            'bold' => true
        ),
        'fill' => array(
            'fillType' => Fill::FILL_SOLID,
            'startColor' => array(
                'rgb' => 'F4CCCC'
            )
        ),
        'alignment' => array(
            'horizontal' =>
            Alignment::HORIZONTAL_CENTER,
            'vertical' =>
            Alignment::VERTICAL_CENTER
        ),
        'borders' => array(
            'allBorders' => array(
                'borderStyle' =>
                Border::BORDER_THIN,
                'color' => array(
                    'rgb' => '808080'
                )
            )
        )
    )
);

$hojaResiduosPeligrosos->getStyle(
    'F7:I' . $filaTotalResiduosPeligrosos
)->getNumberFormat()
    ->setFormatCode('#,##0.00');

$hojaResiduosPeligrosos->getStyle(
    'A6:Q' . $filaTotalResiduosPeligrosos
)->getAlignment()
    ->setVertical(
        Alignment::VERTICAL_CENTER
    );

$hojaResiduosPeligrosos->getStyle(
    'E7:Q' . $filaTotalResiduosPeligrosos
)->getAlignment()
    ->setWrapText(true);

$anchosResiduosPeligrosos = array(
    'A' => 8,
    'B' => 16,
    'C' => 14,
    'D' => 18,
    'E' => 35,
    'F' => 15,
    'G' => 15,
    'H' => 16,
    'I' => 17,
    'J' => 24,
    'K' => 20,
    'L' => 16,
    'M' => 28,
    'N' => 28,
    'O' => 20,
    'P' => 28,
    'Q' => 24
);

foreach (
    $anchosResiduosPeligrosos
    as $columna => $ancho
) {
    $hojaResiduosPeligrosos
        ->getColumnDimension($columna)
        ->setWidth($ancho);
}

$hojaResiduosPeligrosos->freezePane('A7');

$hojaResiduosPeligrosos->setAutoFilter(
    'A6:Q' .
        max(
            6,
            $filaResiduosPeligrosos - 1
        )
);

$hojaResiduosPeligrosos->getPageSetup()
    ->setOrientation(
        \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE
    );

$hojaResiduosPeligrosos->getPageSetup()
    ->setFitToWidth(1);

$hojaResiduosPeligrosos->getPageSetup()
    ->setFitToHeight(0);

/*
 * Hoja: Residuos No Peligrosos.
 */
$hojaResiduosNoPeligrosos = $libro->createSheet();

$hojaResiduosNoPeligrosos->setTitle(
    'RES. NO PELIGROSOS'
);

aplicarEncabezadoInstitucional(
    $hojaResiduosNoPeligrosos,
    'BITÁCORA DE CONTROL DE RESIDUOS NO PELIGROSOS',
    'O',
    $rutaLogo
);

/*
 * Filtros utilizados.
 */
$hojaResiduosNoPeligrosos->setCellValue(
    'A4',
    'AÑO'
);

$hojaResiduosNoPeligrosos->setCellValue(
    'B4',
    $anio
);

$hojaResiduosNoPeligrosos->setCellValue(
    'C4',
    'PERÍODO'
);

$hojaResiduosNoPeligrosos->setCellValue(
    'D4',
    $nombreMes
);

$hojaResiduosNoPeligrosos->setCellValue(
    'E4',
    'PROYECTO'
);

$hojaResiduosNoPeligrosos->mergeCells(
    'F4:O4'
);

$hojaResiduosNoPeligrosos->setCellValue(
    'F4',
    $nombreProyecto
);

$hojaResiduosNoPeligrosos->getStyle(
    'A4:O4'
)->applyFromArray($estiloFiltros);

$hojaResiduosNoPeligrosos->getStyle(
    'B4'
)->getFont()->setBold(false);

$hojaResiduosNoPeligrosos->getStyle(
    'D4'
)->getFont()->setBold(false);

$hojaResiduosNoPeligrosos->getStyle(
    'F4:O4'
)->getFont()->setBold(false);

/*
 * Encabezados de la tabla.
 */
$encabezadosResiduosNoPeligrosos = array(
    'N°',
    'FECHA DE ENTREGA',
    'MES',
    'DESCRIPCIÓN DEL RESIDUO',
    'CANTIDAD (KG)',
    'CANTIDAD (TON.)',
    'CANTIDAD (LITROS)',
    'CANTIDAD (GALONES)',
    'PLATAFORMA',
    'MÁQUINA',
    'CLASIFICACIÓN RHOMB',
    'EMPRESA GESTORA',
    'N° MANIFIESTO',
    'ENTREGADO POR',
    'PROYECTO'
);

$filaEncabezadoResiduosNoPeligrosos = 6;

$hojaResiduosNoPeligrosos->fromArray(
    $encabezadosResiduosNoPeligrosos,
    null,
    'A' . $filaEncabezadoResiduosNoPeligrosos
);

aplicarEncabezadoTabla(
    $hojaResiduosNoPeligrosos,
    'A6:O6'
);
$registrosResiduosNoPeligrosos =
    $residuosNoPeligrosos['registros'] ??
    array();

$filaResiduosNoPeligrosos = 7;
$numeroResiduoNoPeligroso = 1;

foreach (
    $registrosResiduosNoPeligrosos
    as $registro
) {
    $hojaResiduosNoPeligrosos->setCellValue(
        'A' . $filaResiduosNoPeligrosos,
        $numeroResiduoNoPeligroso
    );

    $hojaResiduosNoPeligrosos->setCellValue(
        'B' . $filaResiduosNoPeligrosos,
        $registro['fecha_entrega'] ?? ''
    );

    $hojaResiduosNoPeligrosos->setCellValue(
        'C' . $filaResiduosNoPeligrosos,
        $registro['mes'] ?? ''
    );


    $hojaResiduosNoPeligrosos->setCellValue(
        'D' . $filaResiduosNoPeligrosos,
        $registro['descripcion_residuo'] ?? ''
    );

    $hojaResiduosNoPeligrosos->setCellValue(
        'E' . $filaResiduosNoPeligrosos,
        (float) ($registro['kilogramos'] ?? 0)
    );

    $hojaResiduosNoPeligrosos->setCellValue(
        'F' . $filaResiduosNoPeligrosos,
        (float) ($registro['toneladas'] ?? 0)
    );

    $hojaResiduosNoPeligrosos->setCellValue(
        'G' . $filaResiduosNoPeligrosos,
        (float) ($registro['litros'] ?? 0)
    );

    $hojaResiduosNoPeligrosos->setCellValue(
        'H' . $filaResiduosNoPeligrosos,
        (float) ($registro['galones'] ?? 0)
    );

    $hojaResiduosNoPeligrosos->setCellValue(
        'I' . $filaResiduosNoPeligrosos,
        $registro['plataforma'] ?? ''
    );

    $hojaResiduosNoPeligrosos->setCellValue(
        'J' . $filaResiduosNoPeligrosos,
        $registro['maquina'] ?? ''
    );


    $hojaResiduosNoPeligrosos->setCellValue(
        'K' . $filaResiduosNoPeligrosos,
        $registro['clasificacion_rhomb'] ??
            'SIN REGISTRAR'
    );

    $hojaResiduosNoPeligrosos->setCellValue(
        'L' . $filaResiduosNoPeligrosos,
        $registro['gestor'] ?? ''
    );

    $hojaResiduosNoPeligrosos->setCellValueExplicit(
        'M' . $filaResiduosNoPeligrosos,
        (string) ($registro['manifiesto'] ?? ''),
        DataType::TYPE_STRING
    );

    $hojaResiduosNoPeligrosos->setCellValue(
        'N' . $filaResiduosNoPeligrosos,
        $registro['responsable'] ?? ''
    );

    $hojaResiduosNoPeligrosos->setCellValue(
        'O' . $filaResiduosNoPeligrosos,
        $registro['proyecto'] ?? ''
    );

    $filaResiduosNoPeligrosos++;
    $numeroResiduoNoPeligroso++;
}
$filaTotalResiduosNoPeligrosos =
    $filaResiduosNoPeligrosos;

$hojaResiduosNoPeligrosos->mergeCells(
    'A' . $filaTotalResiduosNoPeligrosos .
        ':D' . $filaTotalResiduosNoPeligrosos
);

$hojaResiduosNoPeligrosos->setCellValue(
    'A' . $filaTotalResiduosNoPeligrosos,
    'TOTAL'
);

$hojaResiduosNoPeligrosos->setCellValue(
    'E' . $filaTotalResiduosNoPeligrosos,
    $totalIndicador(
        $residuosNoPeligrosos,
        'kilogramos'
    )
);

$hojaResiduosNoPeligrosos->setCellValue(
    'F' . $filaTotalResiduosNoPeligrosos,
    $totalIndicador(
        $residuosNoPeligrosos,
        'toneladas'
    )
);

$hojaResiduosNoPeligrosos->setCellValue(
    'G' . $filaTotalResiduosNoPeligrosos,
    $totalIndicador(
        $residuosNoPeligrosos,
        'litros'
    )
);

$hojaResiduosNoPeligrosos->setCellValue(
    'H' . $filaTotalResiduosNoPeligrosos,
    $totalIndicador(
        $residuosNoPeligrosos,
        'galones'
    )
);

$hojaResiduosNoPeligrosos->mergeCells(
    'I' . $filaTotalResiduosNoPeligrosos .
        ':O' . $filaTotalResiduosNoPeligrosos
);

$hojaResiduosNoPeligrosos->setCellValue(
    'I' . $filaTotalResiduosNoPeligrosos,
    'REGISTROS: ' .
        count($registrosResiduosNoPeligrosos)
);
if ($filaResiduosNoPeligrosos > 7) {
    aplicarBordesDatos(
        $hojaResiduosNoPeligrosos,
        'A7:O' .
            ($filaResiduosNoPeligrosos - 1)
    );
}

$hojaResiduosNoPeligrosos->getStyle(
    'A' . $filaTotalResiduosNoPeligrosos .
        ':O' . $filaTotalResiduosNoPeligrosos
)->applyFromArray(
    array(
        'font' => array(
            'bold' => true
        ),
        'fill' => array(
            'fillType' => Fill::FILL_SOLID,
            'startColor' => array(
                'rgb' => 'D9EAD3'
            )
        ),
        'alignment' => array(
            'horizontal' =>
            Alignment::HORIZONTAL_CENTER,
            'vertical' =>
            Alignment::VERTICAL_CENTER
        ),
        'borders' => array(
            'allBorders' => array(
                'borderStyle' =>
                Border::BORDER_THIN,
                'color' => array(
                    'rgb' => '808080'
                )
            )
        )
    )
);

$hojaResiduosNoPeligrosos->getStyle(
    'E7:H' . $filaTotalResiduosNoPeligrosos
)->getNumberFormat()
    ->setFormatCode('#,##0.00');

$hojaResiduosNoPeligrosos->getStyle(
    'A6:O' . $filaTotalResiduosNoPeligrosos
)->getAlignment()
    ->setVertical(
        Alignment::VERTICAL_CENTER
    );

$hojaResiduosNoPeligrosos->getStyle(
    'D7:O' . $filaTotalResiduosNoPeligrosos
)->getAlignment()
    ->setWrapText(true);

$anchosResiduosNoPeligrosos = array(
    'A' => 8,
    'B' => 16,
    'C' => 14,
    'D' => 35,
    'E' => 15,
    'F' => 15,
    'G' => 16,
    'H' => 17,
    'I' => 24,
    'J' => 20,
    'K' => 28,
    'L' => 28,
    'M' => 20,
    'N' => 28,
    'O' => 24
);

foreach (
    $anchosResiduosNoPeligrosos
    as $columna => $ancho
) {
    $hojaResiduosNoPeligrosos
        ->getColumnDimension($columna)
        ->setWidth($ancho);
}

$hojaResiduosNoPeligrosos->freezePane('A7');

$hojaResiduosNoPeligrosos->setAutoFilter(
    'A6:O' .
        max(
            6,
            $filaResiduosNoPeligrosos - 1
        )
);

$hojaResiduosNoPeligrosos->getPageSetup()
    ->setOrientation(
        \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE
    );

$hojaResiduosNoPeligrosos->getPageSetup()
    ->setFitToWidth(1);

$hojaResiduosNoPeligrosos->getPageSetup()
    ->setFitToHeight(0);

$hojaAguaSedes = $libro->createSheet();

$hojaAguaSedes->setTitle(
    'AGUA SEDES'
);

aplicarEncabezadoInstitucional(
    $hojaAguaSedes,
    'CONTROL DE CONSUMO DE AGUA SEDE',
    'H',
    $rutaLogo
);

$hojaAguaSedes->setCellValue(
    'A4',
    'AÑO'
);

$hojaAguaSedes->setCellValue(
    'B4',
    $anio
);

$hojaAguaSedes->setCellValue(
    'C4',
    'PERÍODO'
);

$hojaAguaSedes->setCellValue(
    'D4',
    $nombreMes
);

$hojaAguaSedes->setCellValue(
    'E4',
    'PROYECTO'
);

$hojaAguaSedes->mergeCells(
    'F4:H4'
);

$hojaAguaSedes->setCellValue(
    'F4',
    $nombreProyecto
);

$hojaAguaSedes->getStyle(
    'A4:H4'
)->applyFromArray(
    $estiloFiltros
);

$hojaAguaSedes->getStyle(
    'B4'
)->getFont()->setBold(false);

$hojaAguaSedes->getStyle(
    'D4'
)->getFont()->setBold(false);

$hojaAguaSedes->getStyle(
    'F4:H4'
)->getFont()->setBold(false);

$encabezadosAguaSedes = array(
    'N°',
    'MES',
    'CONSUMO (m³)',
    'CONSUMO (LITROS)',
    'FECHA DE INICIO',
    'FECHA DE CORTE',
    'SEDE / PROYECTO',
    'RESPONSABLE'
);

$hojaAguaSedes->fromArray(
    $encabezadosAguaSedes,
    null,
    'A6'
);

aplicarEncabezadoTabla(
    $hojaAguaSedes,
    'A6:H6'
);

$registrosAguaSedes =
    $aguaSedes['registros'] ??
    array();

$filaAguaSedes = 7;
$numeroAguaSedes = 1;

foreach ($registrosAguaSedes as $registro) {

    $hojaAguaSedes->setCellValue(
        'A' . $filaAguaSedes,
        $numeroAguaSedes
    );

    $hojaAguaSedes->setCellValue(
        'B' . $filaAguaSedes,
        $registro['mes'] ?? ''
    );

    $hojaAguaSedes->setCellValue(
        'C' . $filaAguaSedes,
        (float) (
            $registro['metros_cubicos'] ?? 0
        )
    );

    $hojaAguaSedes->setCellValue(
        'D' . $filaAguaSedes,
        (float) (
            $registro['litros'] ?? 0
        )
    );

    $hojaAguaSedes->setCellValue(
        'E' . $filaAguaSedes,
        $registro['fecha_inicio'] ?? ''
    );

    $hojaAguaSedes->setCellValue(
        'F' . $filaAguaSedes,
        $registro['fecha_corte'] ?? ''
    );

    $hojaAguaSedes->setCellValue(
        'G' . $filaAguaSedes,
        $registro['proyecto'] ?? ''
    );

    $hojaAguaSedes->setCellValue(
        'H' . $filaAguaSedes,
        $registro['responsable'] ?? ''
    );

    $filaAguaSedes++;
    $numeroAguaSedes++;
}

$filaTotalAguaSedes = $filaAguaSedes;

$hojaAguaSedes->mergeCells(
    'A' . $filaTotalAguaSedes .
        ':B' . $filaTotalAguaSedes
);

$hojaAguaSedes->setCellValue(
    'A' . $filaTotalAguaSedes,
    'TOTAL'
);

$hojaAguaSedes->setCellValue(
    'C' . $filaTotalAguaSedes,
    $totalIndicador(
        $aguaSedes,
        'metros_cubicos'
    )
);

$hojaAguaSedes->setCellValue(
    'D' . $filaTotalAguaSedes,
    $totalIndicador(
        $aguaSedes,
        'litros'
    )
);

$hojaAguaSedes->mergeCells(
    'E' . $filaTotalAguaSedes .
        ':H' . $filaTotalAguaSedes
);

$hojaAguaSedes->setCellValue(
    'E' . $filaTotalAguaSedes,
    'REGISTROS: ' .
        count($registrosAguaSedes)
);

if ($filaAguaSedes > 7) {
    aplicarBordesDatos(
        $hojaAguaSedes,
        'A7:H' .
            ($filaAguaSedes - 1)
    );
}

$hojaAguaSedes->getStyle(
    'A' . $filaTotalAguaSedes .
        ':H' . $filaTotalAguaSedes
)->applyFromArray(
    array(
        'font' => array(
            'bold' => true
        ),
        'fill' => array(
            'fillType' => Fill::FILL_SOLID,
            'startColor' => array(
                'rgb' => 'D9EAF7'
            )
        ),
        'alignment' => array(
            'horizontal' =>
            Alignment::HORIZONTAL_CENTER,
            'vertical' =>
            Alignment::VERTICAL_CENTER
        ),
        'borders' => array(
            'allBorders' => array(
                'borderStyle' =>
                Border::BORDER_THIN,
                'color' => array(
                    'rgb' => '808080'
                )
            )
        )
    )
);

$hojaAguaSedes->getStyle(
    'C7:D' . $filaTotalAguaSedes
)->getNumberFormat()
    ->setFormatCode('#,##0.00');

$anchosAguaSedes = array(
    'A' => 8,
    'B' => 15,
    'C' => 18,
    'D' => 20,
    'E' => 18,
    'F' => 18,
    'G' => 28,
    'H' => 28
);

foreach (
    $anchosAguaSedes
    as $columna => $ancho
) {
    $hojaAguaSedes
        ->getColumnDimension($columna)
        ->setWidth($ancho);
}

$hojaAguaSedes->getStyle(
    'A6:H' . $filaTotalAguaSedes
)->getAlignment()
    ->setVertical(
        Alignment::VERTICAL_CENTER
    );

$hojaAguaSedes->getStyle(
    'G7:H' . $filaTotalAguaSedes
)->getAlignment()
    ->setWrapText(true);

$hojaAguaSedes->freezePane('A7');

$hojaAguaSedes->setAutoFilter(
    'A6:H' .
        max(
            6,
            $filaAguaSedes - 1
        )
);

$hojaAguaSedes->getPageSetup()
    ->setOrientation(
        \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE
    );

$hojaAguaSedes->getPageSetup()
    ->setFitToWidth(1);

$hojaAguaSedes->getPageSetup()
    ->setFitToHeight(0);

$hojaAguaPozos = $libro->createSheet();

$hojaAguaPozos->setTitle(
    'AGUA PERFORACIÓN'
);

aplicarEncabezadoInstitucional(
    $hojaAguaPozos,
    'CONTROL DE CONSUMO DE AGUA DE PERFORACIÓN',
    'P',
    $rutaLogo
);

$hojaAguaPozos->setCellValue(
    'A4',
    'AÑO'
);

$hojaAguaPozos->setCellValue(
    'B4',
    $anio
);

$hojaAguaPozos->setCellValue(
    'C4',
    'PERÍODO'
);

$hojaAguaPozos->setCellValue(
    'D4',
    $nombreMes
);

$hojaAguaPozos->setCellValue(
    'E4',
    'PROYECTO'
);

$hojaAguaPozos->mergeCells(
    'F4:P4'
);

$hojaAguaPozos->setCellValue(
    'F4',
    $nombreProyecto
);

$hojaAguaPozos->getStyle(
    'A4:P4'
)->applyFromArray(
    $estiloFiltros
);

$hojaAguaPozos->getStyle(
    'B4'
)->getFont()->setBold(false);

$hojaAguaPozos->getStyle(
    'D4'
)->getFont()->setBold(false);

$hojaAguaPozos->getStyle(
    'F4:P4'
)->getFont()->setBold(false);

/*
 * Encabezados de la tabla Agua Pozos.
 */
$encabezadosAguaPozos = array(
    'N°',
    'FECHA DE INICIO',
    'FECHA FINAL',
    'MES',
    'MÁQUINA',
    'PLATAFORMA',
    'POZO',
    'TURNO DÍA MEDICIÓN INICIAL',
    'TURNO DÍA MEDICIÓN FINAL',
    'TURNO NOCHE MEDICIÓN INICIAL',
    'TURNO NOCHE MEDICIÓN FINAL',
    'CONSUMO TOTAL (m³)',
    'CONSUMO TOTAL (LITROS)',
    'PROYECTO',
    'RESPONSABLE',
    'COMENTARIO'
);

$hojaAguaPozos->fromArray(
    $encabezadosAguaPozos,
    null,
    'A6'
);

aplicarEncabezadoTabla(
    $hojaAguaPozos,
    'A6:P6'
);

$registrosAguaPozos =
    $aguaPozos['registros'] ??
    array();

$filaAguaPozos = 7;
$numeroAguaPozos = 1;

foreach ($registrosAguaPozos as $registro) {

    $hojaAguaPozos->setCellValue(
        'A' . $filaAguaPozos,
        $numeroAguaPozos
    );

    $hojaAguaPozos->setCellValue(
        'B' . $filaAguaPozos,
        $registro['fecha_inicio'] ?? ''
    );

    $hojaAguaPozos->setCellValue(
        'C' . $filaAguaPozos,
        $registro['fecha_final'] ?? ''
    );

    $hojaAguaPozos->setCellValue(
        'D' . $filaAguaPozos,
        $registro['mes'] ?? ''
    );

    $hojaAguaPozos->setCellValue(
        'E' . $filaAguaPozos,
        $registro['maquina'] ?? ''
    );

    $hojaAguaPozos->setCellValue(
        'F' . $filaAguaPozos,
        $registro['plataforma'] ?? ''
    );

    $hojaAguaPozos->setCellValue(
        'G' . $filaAguaPozos,
        $registro['pozo'] ?? ''
    );

    $hojaAguaPozos->setCellValue(
        'H' . $filaAguaPozos,
        (float) (
            $registro['dia_inicial'] ?? 0
        )
    );

    $hojaAguaPozos->setCellValue(
        'I' . $filaAguaPozos,
        (float) (
            $registro['dia_final'] ?? 0
        )
    );

    $hojaAguaPozos->setCellValue(
        'J' . $filaAguaPozos,
        (float) (
            $registro['noche_inicial'] ?? 0
        )
    );

    $hojaAguaPozos->setCellValue(
        'K' . $filaAguaPozos,
        (float) (
            $registro['noche_final'] ?? 0
        )
    );

    $hojaAguaPozos->setCellValue(
        'L' . $filaAguaPozos,
        (float) (
            $registro['metros_cubicos'] ?? 0
        )
    );

    $hojaAguaPozos->setCellValue(
        'M' . $filaAguaPozos,
        (float) (
            $registro['litros'] ?? 0
        )
    );

    $hojaAguaPozos->setCellValue(
        'N' . $filaAguaPozos,
        $registro['proyecto'] ?? ''
    );

    $hojaAguaPozos->setCellValue(
        'O' . $filaAguaPozos,
        $registro['responsable'] ?? ''
    );

    $hojaAguaPozos->setCellValue(
        'P' . $filaAguaPozos,
        $registro['comentario'] ?? ''
    );

    $filaAguaPozos++;
    $numeroAguaPozos++;
}

$filaTotalAguaPozos = $filaAguaPozos;

$hojaAguaPozos->mergeCells(
    'A' . $filaTotalAguaPozos .
        ':K' . $filaTotalAguaPozos
);

$hojaAguaPozos->setCellValue(
    'A' . $filaTotalAguaPozos,
    'TOTAL'
);

$hojaAguaPozos->setCellValue(
    'L' . $filaTotalAguaPozos,
    $totalIndicador(
        $aguaPozos,
        'metros_cubicos'
    )
);

$hojaAguaPozos->setCellValue(
    'M' . $filaTotalAguaPozos,
    $totalIndicador(
        $aguaPozos,
        'litros'
    )
);

$hojaAguaPozos->mergeCells(
    'N' . $filaTotalAguaPozos .
        ':P' . $filaTotalAguaPozos
);

$hojaAguaPozos->setCellValue(
    'N' . $filaTotalAguaPozos,
    'REGISTROS: ' .
        count($registrosAguaPozos)
);

if ($filaAguaPozos > 7) {
    aplicarBordesDatos(
        $hojaAguaPozos,
        'A7:P' .
            ($filaAguaPozos - 1)
    );
}

$hojaAguaPozos->getStyle(
    'A' . $filaTotalAguaPozos .
        ':P' . $filaTotalAguaPozos
)->applyFromArray(
    array(
        'font' => array(
            'bold' => true
        ),
        'fill' => array(
            'fillType' =>
            Fill::FILL_SOLID,
            'startColor' => array(
                'rgb' => 'D9EAF7'
            )
        ),
        'alignment' => array(
            'horizontal' =>
            Alignment::HORIZONTAL_CENTER,
            'vertical' =>
            Alignment::VERTICAL_CENTER
        ),
        'borders' => array(
            'allBorders' => array(
                'borderStyle' =>
                Border::BORDER_THIN,
                'color' => array(
                    'rgb' => '808080'
                )
            )
        )
    )
);

$hojaAguaPozos->getStyle(
    'H7:M' . $filaTotalAguaPozos
)->getNumberFormat()
    ->setFormatCode('#,##0.00');

$anchosAguaPozos = array(
    'A' => 8,
    'B' => 17,
    'C' => 17,
    'D' => 15,
    'E' => 20,
    'F' => 24,
    'G' => 20,
    'H' => 22,
    'I' => 22,
    'J' => 24,
    'K' => 24,
    'L' => 20,
    'M' => 22,
    'N' => 28,
    'O' => 28,
    'P' => 35
);

foreach (
    $anchosAguaPozos
    as $columna => $ancho
) {
    $hojaAguaPozos
        ->getColumnDimension($columna)
        ->setWidth($ancho);
}

$hojaAguaPozos->getStyle(
    'A6:P' . $filaTotalAguaPozos
)->getAlignment()
    ->setVertical(
        Alignment::VERTICAL_CENTER
    );

$hojaAguaPozos->getStyle(
    'E7:G' . $filaTotalAguaPozos
)->getAlignment()
    ->setWrapText(true);

$hojaAguaPozos->getStyle(
    'N7:P' . $filaTotalAguaPozos
)->getAlignment()
    ->setWrapText(true);

$hojaAguaPozos->getRowDimension(6)
    ->setRowHeight(45);

$hojaAguaPozos->freezePane('A7');

$hojaAguaPozos->setAutoFilter(
    'A6:P' .
        max(
            6,
            $filaAguaPozos - 1
        )
);

$hojaAguaPozos->getPageSetup()
    ->setOrientation(
        \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE
    );

$hojaAguaPozos->getPageSetup()
    ->setFitToWidth(1);

$hojaAguaPozos->getPageSetup()
    ->setFitToHeight(0);

$hojaAguaPozos->getPageMargins()
    ->setTop(0.4);

$hojaAguaPozos->getPageMargins()
    ->setBottom(0.4);

$hojaAguaPozos->getPageMargins()
    ->setLeft(0.3);

$hojaAguaPozos->getPageMargins()
    ->setRight(0.3);

/*
 * Hoja: Energía.
 */
$hojaEnergia = $libro->createSheet();

$hojaEnergia->setTitle(
    'ENERGÍA'
);

aplicarEncabezadoInstitucional(
    $hojaEnergia,
    'CONTROL DE CONSUMO DE ENERGÍA',
    'G',
    $rutaLogo
);

/*
 * Filtros utilizados.
 */
$hojaEnergia->setCellValue(
    'A4',
    'AÑO'
);

$hojaEnergia->setCellValue(
    'B4',
    $anio
);

$hojaEnergia->setCellValue(
    'C4',
    'PERÍODO'
);

$hojaEnergia->setCellValue(
    'D4',
    $nombreMes
);

$hojaEnergia->setCellValue(
    'E4',
    'PROYECTO'
);

$hojaEnergia->mergeCells(
    'F4:G4'
);

$hojaEnergia->setCellValue(
    'F4',
    $nombreProyecto
);

$hojaEnergia->getStyle(
    'A4:G4'
)->applyFromArray(
    $estiloFiltros
);

$hojaEnergia->getStyle(
    'B4'
)->getFont()->setBold(false);

$hojaEnergia->getStyle(
    'D4'
)->getFont()->setBold(false);

$hojaEnergia->getStyle(
    'F4:G4'
)->getFont()->setBold(false);


/*
 * Encabezados de la tabla Energía.
 */
$encabezadosEnergia = array(
    'N°',
    'FECHA DE INICIO',
    'FECHA DE CORTE',
    'MES',
    'CONSUMO (kWh)',
    'PROYECTO',
    'RESPONSABLE'
);

$hojaEnergia->fromArray(
    $encabezadosEnergia,
    null,
    'A6'
);

aplicarEncabezadoTabla(
    $hojaEnergia,
    'A6:G6'
);

$registrosEnergia =
    $energia['registros'] ??
    array();

$filaEnergia = 7;
$numeroEnergia = 1;

foreach ($registrosEnergia as $registro) {

    $hojaEnergia->setCellValue(
        'A' . $filaEnergia,
        $numeroEnergia
    );

    $hojaEnergia->setCellValue(
        'B' . $filaEnergia,
        $registro['fecha_inicio'] ?? ''
    );

    $hojaEnergia->setCellValue(
        'C' . $filaEnergia,
        $registro['fecha_corte'] ?? ''
    );

    $hojaEnergia->setCellValue(
        'D' . $filaEnergia,
        $registro['mes'] ?? ''
    );

    $hojaEnergia->setCellValue(
        'E' . $filaEnergia,
        (float) (
            $registro['consumo_kwh'] ?? 0
        )
    );

    $hojaEnergia->setCellValue(
        'F' . $filaEnergia,
        $registro['proyecto'] ?? ''
    );

    $hojaEnergia->setCellValue(
        'G' . $filaEnergia,
        $registro['responsable'] ?? ''
    );

    $filaEnergia++;
    $numeroEnergia++;
}

$filaTotalEnergia = $filaEnergia;

$hojaEnergia->mergeCells(
    'A' . $filaTotalEnergia .
        ':D' . $filaTotalEnergia
);

$hojaEnergia->setCellValue(
    'A' . $filaTotalEnergia,
    'TOTAL'
);

$hojaEnergia->setCellValue(
    'E' . $filaTotalEnergia,
    $totalIndicador(
        $energia,
        'kwh'
    )
);

$hojaEnergia->mergeCells(
    'F' . $filaTotalEnergia .
        ':G' . $filaTotalEnergia
);

$hojaEnergia->setCellValue(
    'F' . $filaTotalEnergia,
    'REGISTROS: ' .
        count($registrosEnergia)
);

if ($filaEnergia > 7) {
    aplicarBordesDatos(
        $hojaEnergia,
        'A7:G' .
            ($filaEnergia - 1)
    );
}

$hojaEnergia->getStyle(
    'A' . $filaTotalEnergia .
        ':G' . $filaTotalEnergia
)->applyFromArray(
    array(
        'font' => array(
            'bold' => true
        ),
        'fill' => array(
            'fillType' =>
            Fill::FILL_SOLID,
            'startColor' => array(
                'rgb' => 'FFF2CC'
            )
        ),
        'alignment' => array(
            'horizontal' =>
            Alignment::HORIZONTAL_CENTER,
            'vertical' =>
            Alignment::VERTICAL_CENTER
        ),
        'borders' => array(
            'allBorders' => array(
                'borderStyle' =>
                Border::BORDER_THIN,
                'color' => array(
                    'rgb' => '808080'
                )
            )
        )
    )
);

$hojaEnergia->getStyle(
    'E7:E' . $filaTotalEnergia
)->getNumberFormat()
    ->setFormatCode('#,##0.00');

$anchosEnergia = array(
    'A' => 8,
    'B' => 18,
    'C' => 18,
    'D' => 15,
    'E' => 20,
    'F' => 30,
    'G' => 28
);

foreach (
    $anchosEnergia
    as $columna => $ancho
) {
    $hojaEnergia
        ->getColumnDimension($columna)
        ->setWidth($ancho);
}

$hojaEnergia->getStyle(
    'A6:G' . $filaTotalEnergia
)->getAlignment()
    ->setVertical(
        Alignment::VERTICAL_CENTER
    );

$hojaEnergia->getStyle(
    'F7:G' . $filaTotalEnergia
)->getAlignment()
    ->setWrapText(true);

$hojaEnergia->getRowDimension(6)
    ->setRowHeight(35);

$hojaEnergia->freezePane('A7');

$hojaEnergia->setAutoFilter(
    'A6:G' .
        max(
            6,
            $filaEnergia - 1
        )
);

$hojaEnergia->getPageSetup()
    ->setOrientation(
        \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE
    );

$hojaEnergia->getPageSetup()
    ->setFitToWidth(1);

$hojaEnergia->getPageSetup()
    ->setFitToHeight(0);

$hojaEnergia->getPageMargins()
    ->setTop(0.4);

$hojaEnergia->getPageMargins()
    ->setBottom(0.4);

$hojaEnergia->getPageMargins()
    ->setLeft(0.3);

$hojaEnergia->getPageMargins()
    ->setRight(0.3);

/*
 * Hoja: Aditivos.
 */
$hojaAditivos = $libro->createSheet();

$hojaAditivos->setTitle(
    'ADITIVOS'
);

aplicarEncabezadoInstitucional(
    $hojaAditivos,
    'CONTROL DE CONSUMO DE ADITIVOS',
    'J',
    $rutaLogo
);

/*
 * Filtros utilizados.
 */
$hojaAditivos->setCellValue(
    'A4',
    'AÑO'
);

$hojaAditivos->setCellValue(
    'B4',
    $anio
);

$hojaAditivos->setCellValue(
    'C4',
    'PERÍODO'
);

$hojaAditivos->setCellValue(
    'D4',
    $nombreMes
);

$hojaAditivos->setCellValue(
    'E4',
    'PROYECTO'
);

$hojaAditivos->mergeCells(
    'F4:J4'
);

$hojaAditivos->setCellValue(
    'F4',
    $nombreProyecto
);

$hojaAditivos->getStyle(
    'A4:J4'
)->applyFromArray(
    $estiloFiltros
);

$hojaAditivos->getStyle(
    'B4'
)->getFont()->setBold(false);

$hojaAditivos->getStyle(
    'D4'
)->getFont()->setBold(false);

$hojaAditivos->getStyle(
    'F4:J4'
)->getFont()->setBold(false);

/*
 * Encabezados de la tabla Aditivos.
 */
$encabezadosAditivos = array(
    'N°',
    'FECHA',
    'MES',
    'MÁQUINA',
    'POZO',
    'ADITIVO',
    'CANTIDAD (KG)',
    'CANTIDAD (LITROS)',
    'PROYECTO',
    'RESPONSABLE'
);

$hojaAditivos->fromArray(
    $encabezadosAditivos,
    null,
    'A6'
);

aplicarEncabezadoTabla(
    $hojaAditivos,
    'A6:J6'
);

$registrosAditivos =
    $aditivos['registros'] ??
    array();

$filaAditivos = 7;
$numeroAditivos = 1;

foreach ($registrosAditivos as $registro) {

    $hojaAditivos->setCellValue(
        'A' . $filaAditivos,
        $numeroAditivos
    );

    $hojaAditivos->setCellValue(
        'B' . $filaAditivos,
        $registro['fecha'] ?? ''
    );

    $hojaAditivos->setCellValue(
        'C' . $filaAditivos,
        $registro['mes'] ?? ''
    );

    $hojaAditivos->setCellValue(
        'D' . $filaAditivos,
        $registro['maquina'] ?? ''
    );

    $hojaAditivos->setCellValue(
        'E' . $filaAditivos,
        $registro['pozo'] ?? ''
    );

    $hojaAditivos->setCellValue(
        'F' . $filaAditivos,
        $registro['aditivo'] ?? ''
    );

    $hojaAditivos->setCellValue(
        'G' . $filaAditivos,
        (float) (
            $registro['kilogramos'] ?? 0
        )
    );

    $hojaAditivos->setCellValue(
        'H' . $filaAditivos,
        (float) (
            $registro['litros'] ?? 0
        )
    );

    $hojaAditivos->setCellValue(
        'I' . $filaAditivos,
        $registro['proyecto'] ?? ''
    );

    $hojaAditivos->setCellValue(
        'J' . $filaAditivos,
        $registro['responsable'] ?? ''
    );

    $filaAditivos++;
    $numeroAditivos++;
}


$filaTotalAditivos = $filaAditivos;

$hojaAditivos->mergeCells(
    'A' . $filaTotalAditivos .
        ':F' . $filaTotalAditivos
);

$hojaAditivos->setCellValue(
    'A' . $filaTotalAditivos,
    'TOTAL'
);

$hojaAditivos->setCellValue(
    'G' . $filaTotalAditivos,
    $totalIndicador(
        $aditivos,
        'kilogramos'
    )
);

$hojaAditivos->setCellValue(
    'H' . $filaTotalAditivos,
    $totalIndicador(
        $aditivos,
        'litros'
    )
);

$hojaAditivos->mergeCells(
    'I' . $filaTotalAditivos .
        ':J' . $filaTotalAditivos
);

$hojaAditivos->setCellValue(
    'I' . $filaTotalAditivos,
    'REGISTROS: ' .
        count($registrosAditivos)
);

if ($filaAditivos > 7) {
    aplicarBordesDatos(
        $hojaAditivos,
        'A7:J' .
            ($filaAditivos - 1)
    );
}

$hojaAditivos->getStyle(
    'A' . $filaTotalAditivos .
        ':J' . $filaTotalAditivos
)->applyFromArray(
    array(
        'font' => array(
            'bold' => true
        ),
        'fill' => array(
            'fillType' =>
            Fill::FILL_SOLID,
            'startColor' => array(
                'rgb' => 'E2F0D9'
            )
        ),
        'alignment' => array(
            'horizontal' =>
            Alignment::HORIZONTAL_CENTER,
            'vertical' =>
            Alignment::VERTICAL_CENTER
        ),
        'borders' => array(
            'allBorders' => array(
                'borderStyle' =>
                Border::BORDER_THIN,
                'color' => array(
                    'rgb' => '808080'
                )
            )
        )
    )
);

$hojaAditivos->getStyle(
    'G7:H' . $filaTotalAditivos
)->getNumberFormat()
    ->setFormatCode('#,##0.00');

$anchosAditivos = array(
    'A' => 8,
    'B' => 17,
    'C' => 15,
    'D' => 22,
    'E' => 20,
    'F' => 30,
    'G' => 18,
    'H' => 20,
    'I' => 28,
    'J' => 28
);

foreach (
    $anchosAditivos
    as $columna => $ancho
) {
    $hojaAditivos
        ->getColumnDimension($columna)
        ->setWidth($ancho);
}

$hojaAditivos->getStyle(
    'A6:J' . $filaTotalAditivos
)->getAlignment()
    ->setVertical(
        Alignment::VERTICAL_CENTER
    );

$hojaAditivos->getStyle(
    'D7:F' . $filaTotalAditivos
)->getAlignment()
    ->setWrapText(true);

$hojaAditivos->getStyle(
    'I7:J' . $filaTotalAditivos
)->getAlignment()
    ->setWrapText(true);

$hojaAditivos->getRowDimension(6)
    ->setRowHeight(35);

$hojaAditivos->freezePane('A7');

$hojaAditivos->setAutoFilter(
    'A6:J' .
        max(
            6,
            $filaAditivos - 1
        )
);

$hojaAditivos->getPageSetup()
    ->setOrientation(
        \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE
    );

$hojaAditivos->getPageSetup()
    ->setFitToWidth(1);

$hojaAditivos->getPageSetup()
    ->setFitToHeight(0);

$hojaAditivos->getPageMargins()
    ->setTop(0.4);

$hojaAditivos->getPageMargins()
    ->setBottom(0.4);

$hojaAditivos->getPageMargins()
    ->setLeft(0.3);

$hojaAditivos->getPageMargins()
    ->setRight(0.3);


/*
 * Hoja: Combustible.
 */
$hojaCombustible = $libro->createSheet();

$hojaCombustible->setTitle(
    'COMBUSTIBLE'
);

aplicarEncabezadoInstitucional(
    $hojaCombustible,
    'CONTROL DE CONSUMO DE COMBUSTIBLE',
    'L',
    $rutaLogo
);

/*
 * Filtros utilizados.
 */
$hojaCombustible->setCellValue(
    'A4',
    'AÑO'
);

$hojaCombustible->setCellValue(
    'B4',
    $anio
);

$hojaCombustible->setCellValue(
    'C4',
    'PERÍODO'
);

$hojaCombustible->setCellValue(
    'D4',
    $nombreMes
);

$hojaCombustible->setCellValue(
    'E4',
    'PROYECTO'
);

$hojaCombustible->mergeCells(
    'F4:L4'
);

$hojaCombustible->setCellValue(
    'F4',
    $nombreProyecto
);

$hojaCombustible->getStyle(
    'A4:L4'
)->applyFromArray(
    $estiloFiltros
);

$hojaCombustible->getStyle(
    'B4'
)->getFont()->setBold(false);

$hojaCombustible->getStyle(
    'D4'
)->getFont()->setBold(false);

$hojaCombustible->getStyle(
    'F4:L4'
)->getFont()->setBold(false);

$encabezadosCombustible = array(
    'N°',
    'FECHA',
    'MES',
    'FUENTE DE CONSUMO',
    'CLASIFICACIÓN RHOMB',
    'IDENTIFICACIÓN',
    'VEHÍCULO',
    'TIPO DE COMBUSTIBLE',
    'CONSUMO (GALONES)',
    'CONSUMO (LITROS)',
    'PROYECTO',
    'RESPONSABLE'
);

$hojaCombustible->fromArray(
    $encabezadosCombustible,
    null,
    'A6'
);

aplicarEncabezadoTabla(
    $hojaCombustible,
    'A6:L6'
);

$registrosCombustible =
    $combustible['registros'] ??
    array();

$filaCombustible = 7;
$numeroCombustible = 1;

foreach ($registrosCombustible as $registro) {

    $hojaCombustible->setCellValue(
        'A' . $filaCombustible,
        $numeroCombustible
    );

    $hojaCombustible->setCellValue(
        'B' . $filaCombustible,
        $registro['fecha'] ?? ''
    );

    $hojaCombustible->setCellValue(
        'C' . $filaCombustible,
        $registro['mes'] ?? ''
    );

    $hojaCombustible->setCellValue(
        'D' . $filaCombustible,
        $registro['fuente_consumo'] ?? ''
    );

    $hojaCombustible->setCellValue(
        'E' . $filaCombustible,
        $registro['clasificacion_rhomb'] ?? ''
    );

    $hojaCombustible->setCellValue(
        'F' . $filaCombustible,
        $registro['identificacion'] ?? ''
    );

    $hojaCombustible->setCellValue(
        'G' . $filaCombustible,
        $registro['vehiculo'] ?? ''
    );

    $hojaCombustible->setCellValue(
        'H' . $filaCombustible,
        $registro['tipo_combustible'] ?? ''
    );

    $hojaCombustible->setCellValue(
        'I' . $filaCombustible,
        (float) (
            $registro['galones'] ?? 0
        )
    );

    $hojaCombustible->setCellValue(
        'J' . $filaCombustible,
        (float) (
            $registro['litros'] ?? 0
        )
    );

    $hojaCombustible->setCellValue(
        'K' . $filaCombustible,
        $registro['proyecto'] ?? ''
    );

    $hojaCombustible->setCellValue(
        'L' . $filaCombustible,
        $registro['responsable'] ?? ''
    );

    $filaCombustible++;
    $numeroCombustible++;
}

$filaTotalCombustible = $filaCombustible;

$hojaCombustible->mergeCells(
    'A' . $filaTotalCombustible .
        ':H' . $filaTotalCombustible
);

$hojaCombustible->setCellValue(
    'A' . $filaTotalCombustible,
    'TOTAL'
);

$hojaCombustible->setCellValue(
    'I' . $filaTotalCombustible,
    $totalIndicador(
        $combustible,
        'galones'
    )
);

$hojaCombustible->setCellValue(
    'J' . $filaTotalCombustible,
    $totalIndicador(
        $combustible,
        'litros'
    )
);

$hojaCombustible->mergeCells(
    'K' . $filaTotalCombustible .
        ':L' . $filaTotalCombustible
);

$hojaCombustible->setCellValue(
    'K' . $filaTotalCombustible,
    'REGISTROS: ' .
        count($registrosCombustible)
);

if ($filaCombustible > 7) {
    aplicarBordesDatos(
        $hojaCombustible,
        'A7:L' .
            ($filaCombustible - 1)
    );
}

$hojaCombustible->getStyle(
    'A' . $filaTotalCombustible .
        ':L' . $filaTotalCombustible
)->applyFromArray(
    array(
        'font' => array(
            'bold' => true
        ),
        'fill' => array(
            'fillType' =>
            Fill::FILL_SOLID,
            'startColor' => array(
                'rgb' => 'FCE4D6'
            )
        ),
        'alignment' => array(
            'horizontal' =>
            Alignment::HORIZONTAL_CENTER,
            'vertical' =>
            Alignment::VERTICAL_CENTER
        ),
        'borders' => array(
            'allBorders' => array(
                'borderStyle' =>
                Border::BORDER_THIN,
                'color' => array(
                    'rgb' => '808080'
                )
            )
        )
    )
);

$hojaCombustible->getStyle(
    'I7:J' . $filaTotalCombustible
)->getNumberFormat()
    ->setFormatCode('#,##0.00');

$anchosCombustible = array(
    'A' => 8,
    'B' => 17,
    'C' => 15,
    'D' => 25,
    'E' => 26,
    'F' => 20,
    'G' => 28,
    'H' => 24,
    'I' => 20,
    'J' => 20,
    'K' => 28,
    'L' => 28
);

foreach (
    $anchosCombustible
    as $columna => $ancho
) {
    $hojaCombustible
        ->getColumnDimension($columna)
        ->setWidth($ancho);
}

$hojaCombustible->getStyle(
    'A6:L' . $filaTotalCombustible
)->getAlignment()
    ->setVertical(
        Alignment::VERTICAL_CENTER
    );

$hojaCombustible->getStyle(
    'D7:H' . $filaTotalCombustible
)->getAlignment()
    ->setWrapText(true);

$hojaCombustible->getStyle(
    'K7:L' . $filaTotalCombustible
)->getAlignment()
    ->setWrapText(true);

$hojaCombustible->getRowDimension(6)
    ->setRowHeight(40);

$hojaCombustible->freezePane('A7');

$hojaCombustible->setAutoFilter(
    'A6:L' .
        max(
            6,
            $filaCombustible - 1
        )
);

$hojaCombustible->getPageSetup()
    ->setOrientation(
        \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE
    );

$hojaCombustible->getPageSetup()
    ->setFitToWidth(1);

$hojaCombustible->getPageSetup()
    ->setFitToHeight(0);

$hojaCombustible->getPageMargins()
    ->setTop(0.4);

$hojaCombustible->getPageMargins()
    ->setBottom(0.4);

$hojaCombustible->getPageMargins()
    ->setLeft(0.3);

$hojaCombustible->getPageMargins()
    ->setRight(0.3);



$periodoArchivo = $mes === 0
    ? 'TODO-EL-ANIO'
    : strtoupper(
        str_replace(
            ' ',
            '-',
            $nombreMes
        )
    );

$proyectoArchivo = strtoupper(
    str_replace(
        array(
            ' ',
            '/',
            '\\'
        ),
        '-',
        $nombreProyecto
    )
);

$nombreArchivo =
    'CONSOLIDADO-HSE-' .
    $anio .
    '-' .
    $periodoArchivo .
    '-' .
    $proyectoArchivo .
    '.xlsx';

header(
    'Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
);

header(
    'Content-Disposition: attachment; filename="' .
        $nombreArchivo .
        '"'
);

header('Cache-Control: max-age=0');
header('Pragma: public');

$libro->setActiveSheetIndex(0);
$writer = new Xlsx($libro);
$writer->save('php://output');

$libro->disconnectWorksheets();


exit;
