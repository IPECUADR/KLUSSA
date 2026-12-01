<?php

session_start();

/*
 * El PDF requiere una sesión válida de KLUSSA.
 */
if (
    !isset($_SESSION['user']) ||
    empty($_SESSION['user'])
) {
    http_response_code(401);
    exit('La sesión no es válida.');
}

$usuarioSesion = trim(
    (string) (
        $_SESSION['user']['username'] ?? ''
    )
);

$rolSesion = (int) (
    $_SESSION['user']['rol'] ?? 0
);

if (
    $usuarioSesion === '' ||
    $rolSesion < 1 ||
    $rolSesion > 7
) {
    http_response_code(403);
    exit('No tiene permisos para generar este documento.');
}

/*
 * Identificar la versión concreta del expediente.
 */
$idBrigadista = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (
    $idBrigadista === false ||
    $idBrigadista === null ||
    $idBrigadista <= 0
) {
    http_response_code(400);
    exit('El expediente solicitado no es válido.');
}

/*
 * Modos permitidos:
 * - ver: mostrar el PDF en el navegador.
 * - descargar: descargar el mismo documento.
 */
$modoPdf = strtolower(
    trim(
        (string) (
            $_GET['modo'] ?? 'ver'
        )
    )
);

if (
    !in_array(
        $modoPdf,
        array(
            'ver',
            'descargar'
        ),
        true
    )
) {
    http_response_code(400);
    exit('El modo de generación no es válido.');
}

require_once(
    dirname(__DIR__) .
    '/CONFIG/sys.brigadistas.php'
);

require_once(
    dirname(__DIR__) .
    '/CONFIG/sys.brigadistas.archivos.php'
);

if (
    !isset($conBrigadistas) ||
    !($conBrigadistas instanceof mysqli)
) {
    http_response_code(500);
    exit('No fue posible establecer la conexión.');
}

require_once(
    __DIR__ .
    '/fpdf/fpdf.php'
);


function cerrarPdfConError(
    $conexion,
    $mensaje,
    $codigoHttp = 500
) {
    if ($conexion instanceof mysqli) {
        mysqli_close($conexion);
    }

    http_response_code(
        $codigoHttp
    );

    exit($mensaje);
}

function resolverRutaHistoricaFirma(
    $rutaRegistrada,
    $directorioPermitido,
    $nombreArchivoPermitido
) {
    $rutaRegistrada = trim(
        (string) $rutaRegistrada
    );

    $directorioPermitido = rtrim(
        (string) $directorioPermitido,
        '/\\'
    );

    $nombreArchivoPermitido = trim(
        (string) $nombreArchivoPermitido
    );

    if (
        $rutaRegistrada === '' ||
        $directorioPermitido === '' ||
        $nombreArchivoPermitido === ''
    ) {
        return null;
    }

    $nombreRegistrado = basename(
        str_replace(
            '\\',
            '/',
            $rutaRegistrada
        )
    );

    if (
        $nombreRegistrado !==
        $nombreArchivoPermitido
    ) {
        return null;
    }

    $rutaNormalizada = str_replace(
        '\\',
        '/',
        $rutaRegistrada
    );

    $marcaDirectorio =
        '/FILES/BRIGADISTAS/';

    $posicionDirectorio = stripos(
        $rutaNormalizada,
        $marcaDirectorio
    );

    if ($posicionDirectorio === false) {
        return null;
    }

    $rutaRelativa = substr(
        $rutaNormalizada,
        $posicionDirectorio +
            strlen($marcaDirectorio)
    );

    $partesRuta = array_values(
        array_filter(
            explode(
                '/',
                $rutaRelativa
            ),
            static function ($parte) {
                return (
                    $parte !== '' &&
                    $parte !== '.' &&
                    $parte !== '..'
                );
            }
        )
    );

    if (count($partesRuta) !== 3) {
        return null;
    }

    if (
        $partesRuta[2] !==
        $nombreArchivoPermitido
    ) {
        return null;
    }

    if (
        !preg_match(
            '/^[0-9]{10,15}$/',
            $partesRuta[0]
        )
    ) {
        return null;
    }

    if (
        !preg_match(
            '/^version_[1-9][0-9]*$/',
            $partesRuta[1]
        )
    ) {
        return null;
    }

    $rutaCandidata =
        $directorioPermitido .
        DIRECTORY_SEPARATOR .
        $partesRuta[0] .
        DIRECTORY_SEPARATOR .
        $partesRuta[1] .
        DIRECTORY_SEPARATOR .
        $partesRuta[2];

    $rutaBaseReal = realpath(
        $directorioPermitido
    );

    $rutaFirmaReal = realpath(
        $rutaCandidata
    );

    if (
        $rutaBaseReal === false ||
        $rutaFirmaReal === false ||
        !is_file($rutaFirmaReal) ||
        !is_readable($rutaFirmaReal)
    ) {
        return null;
    }

    $prefijoPermitido =
        rtrim(
            $rutaBaseReal,
            DIRECTORY_SEPARATOR
        ) .
        DIRECTORY_SEPARATOR;

    if (
        strpos(
            $rutaFirmaReal,
            $prefijoPermitido
        ) !== 0
    ) {
        return null;
    }

    return $rutaFirmaReal;
}


function prepararFirmaParaPdf(
    $rutaOriginal
) {
    $rutaOriginal = trim(
        (string) $rutaOriginal
    );

    if (
        $rutaOriginal === '' ||
        !is_file($rutaOriginal) ||
        !is_readable($rutaOriginal)
    ) {
        return null;
    }

    $informacionImagen = @getimagesize(
        $rutaOriginal
    );

    if (
        !is_array($informacionImagen) ||
        ($informacionImagen[2] ?? 0) !== IMAGETYPE_PNG
    ) {
        return null;
    }

    $imagenOriginal = @imagecreatefrompng(
        $rutaOriginal
    );

    if ($imagenOriginal === false) {
        return null;
    }

    $anchoOriginal = imagesx(
        $imagenOriginal
    );

    $altoOriginal = imagesy(
        $imagenOriginal
    );

    if (
        $anchoOriginal <= 0 ||
        $altoOriginal <= 0
    ) {
        imagedestroy(
            $imagenOriginal
        );

        return null;
    }

    $imagenCompatible = imagecreatetruecolor(
        $anchoOriginal,
        $altoOriginal
    );

    if ($imagenCompatible === false) {
        imagedestroy(
            $imagenOriginal
        );

        return null;
    }

    imagealphablending(
        $imagenCompatible,
        false
    );

    imagesavealpha(
        $imagenCompatible,
        true
    );

    $transparente = imagecolorallocatealpha(
        $imagenCompatible,
        255,
        255,
        255,
        127
    );

    imagefilledrectangle(
        $imagenCompatible,
        0,
        0,
        $anchoOriginal,
        $altoOriginal,
        $transparente
    );

    imagecopy(
        $imagenCompatible,
        $imagenOriginal,
        0,
        0,
        0,
        0,
        $anchoOriginal,
        $altoOriginal
    );

    imageinterlace(
        $imagenCompatible,
        false
    );

    $rutaTemporal = tempnam(
        sys_get_temp_dir(),
        'klussa_firma_'
    );

    if ($rutaTemporal === false) {
        imagedestroy(
            $imagenCompatible
        );

        imagedestroy(
            $imagenOriginal
        );

        return null;
    }

    $rutaTemporalPng =
        $rutaTemporal .
        '.png';

    @unlink(
        $rutaTemporal
    );

    $guardada = imagepng(
        $imagenCompatible,
        $rutaTemporalPng,
        6
    );

    imagedestroy(
        $imagenCompatible
    );

    imagedestroy(
        $imagenOriginal
    );

    if (
        !$guardada ||
        !is_file($rutaTemporalPng)
    ) {
        @unlink(
            $rutaTemporalPng
        );

        return null;
    }

    return array(
        'ruta' =>
        $rutaTemporalPng,
        'ancho' =>
        $anchoOriginal,
        'alto' =>
        $altoOriginal
    );
}

function textoPdf(
    $texto
) {
    $texto = (string) $texto;

    $convertido = iconv(
        'UTF-8',
        'windows-1252//TRANSLIT',
        $texto
    );

    return $convertido !== false
        ? $convertido
        : $texto;
}

class PdfHojaVidaBrigadista extends FPDF
{
    private $textoExpediente = '';
    private $textoEstado = '';

    public function establecerEncabezadoExpediente(
        $textoExpediente,
        $textoEstado
    ) {
        $this->textoExpediente = trim(
            (string) $textoExpediente
        );

        $this->textoEstado = trim(
            (string) $textoEstado
        );
    }
    private $azul = array(11, 34, 64);
    private $naranja = array(232, 121, 36);
    private $grisFondo = array(245, 247, 249);
    private $grisLinea = array(220, 226, 232);
    private $grisTexto = array(90, 105, 120);

    public function asegurarEspacio(
        $altoNecesario,
        $limiteInferior = 270
    ) {
        $altoNecesario = (float) $altoNecesario;
        $limiteInferior = (float) $limiteInferior;

        if (
            $this->GetY() + $altoNecesario >
            $limiteInferior
        ) {
            $this->AddPage();

            return true;
        }

        return false;
    }

    public function Header()
    {
        $rutaLogo =
            dirname(__DIR__) .
            '/IMAGE/logo_pdf.png';

        if (is_file($rutaLogo)) {
            $this->Image(
                $rutaLogo,
                12,
                9,
                18,
                0,
                'PNG'
            );
        }

        $this->SetTextColor(
            $this->azul[0],
            $this->azul[1],
            $this->azul[2]
        );

        $this->SetFont(
            'Arial',
            'B',
            18
        );

        $this->SetXY(
            34,
            11
        );

        $this->Cell(
            85,
            7,
            textoPdf('KLUANE'),
            0,
            1
        );

        $this->SetFont(
            'Arial',
            '',
            8
        );

        $this->SetX(
            34
        );

        $this->Cell(
            85,
            5,
            textoPdf('DRILLING ECUADOR'),
            0,
            0
        );

        $this->SetXY(
            157,
            10
        );

        $this->SetFont(
            'Arial',
            'B',
            9
        );

        $this->Cell(
            40,
            5,
            textoPdf('EC-HSE-F-59'),
            0,
            1,
            'R'
        );

        $this->SetX(
            157
        );

        $this->SetFont(
            'Arial',
            '',
            8
        );

        $this->Cell(
            40,
            5,
            textoPdf('Rev-2 · ene-2024'),
            0,
            1,
            'R'
        );

        $this->SetDrawColor(
            $this->naranja[0],
            $this->naranja[1],
            $this->naranja[2]
        );

        $this->SetLineWidth(
            0.8
        );

        $this->Line(
            12,
            30,
            198,
            30
        );

        $this->SetXY(
            12,
            33
        );

        $this->SetFont(
            'Arial',
            '',
            7
        );

        $this->SetTextColor(
            $this->grisTexto[0],
            $this->grisTexto[1],
            $this->grisTexto[2]
        );

        $this->Cell(
            93,
            4,
            textoPdf(
                $this->textoExpediente
            ),
            0,
            0
        );

        $this->Cell(
            93,
            4,
            textoPdf(
                $this->textoEstado
            ),
            0,
            1,
            'R'
        );

        $this->SetDrawColor(
            $this->grisLinea[0],
            $this->grisLinea[1],
            $this->grisLinea[2]
        );

        $this->SetLineWidth(
            0.2
        );

        $this->Line(
            12,
            39,
            198,
            39
        );

        $this->SetXY(
            12,
            43
        );

        $this->SetFont(
            'Arial',
            'B',
            18
        );

        $this->SetTextColor(
            $this->azul[0],
            $this->azul[1],
            $this->azul[2]
        );

        $this->Cell(
            186,
            8,
            textoPdf(
                'HOJA DE VIDA DEL BRIGADISTA'
            ),
            0,
            1
        );

        $this->SetX(
            12
        );

        $this->SetFont(
            'Arial',
            '',
            10
        );

        $this->Cell(
            186,
            5,
            textoPdf('G E S T I Ó N   H S E'),
            0,
            1
        );

        $this->Ln(
            4
        );
    }

    public function Footer()
    {
        $this->SetY(
            -15
        );

        $yLinea = $this->GetY();

        $this->SetDrawColor(
            $this->naranja[0],
            $this->naranja[1],
            $this->naranja[2]
        );

        $this->SetLineWidth(
            0.6
        );

        $this->Line(
            12,
            $yLinea,
            198,
            $yLinea
        );

        $this->SetY(
            $yLinea + 3
        );

        /*
         * Espacio total disponible:
         * 186 mm entre los márgenes.
         *
         * Izquierda: 35 mm
         * Centro:   115 mm
         * Derecha:   36 mm
         */
        $this->SetFont(
            'Arial',
            'B',
            7
        );

        $this->SetTextColor(
            $this->azul[0],
            $this->azul[1],
            $this->azul[2]
        );

        $this->Cell(
            35,
            4,
            textoPdf('KLUSSA'),
            0,
            0,
            'L'
        );

        $this->SetFont(
            'Arial',
            '',
            7
        );

        $this->Cell(
            115,
            4,
            textoPdf(
                'Gestión de Respuesta ante Emergencias'
            ),
            0,
            0,
            'C'
        );

        $this->Cell(
            36,
            4,
            textoPdf(
                'Página ' .
                    $this->PageNo() .
                    ' de {nb}'
            ),
            0,
            0,
            'R'
        );
    }

    public function tituloSeccion(
        $numero,
        $titulo
    ) {
        /*
         * Reservar espacio para el título y,
         * como mínimo, el primer campo.
         */
        $this->asegurarEspacio(
            24
        );
        $x = 12;
        $y = $this->GetY();

        $this->SetFillColor(
            $this->grisFondo[0],
            $this->grisFondo[1],
            $this->grisFondo[2]
        );

        $this->RoundedRectSimple(
            $x,
            $y,
            186,
            9,
            2
        );

        $this->SetFillColor(
            $this->naranja[0],
            $this->naranja[1],
            $this->naranja[2]
        );

        $this->Ellipse(
            $x,
            $y - 0.5,
            11,
            10
        );

        $this->SetXY(
            $x,
            $y + 1
        );

        $this->SetFont(
            'Arial',
            'B',
            7
        );

        $this->SetTextColor(
            255,
            255,
            255
        );

        $this->Cell(
            11,
            7,
            textoPdf($numero),
            0,
            0,
            'C'
        );

        $this->SetXY(
            $x + 14,
            $y + 1
        );

        $this->SetFont(
            'Arial',
            'B',
            9
        );

        $this->SetTextColor(
            $this->azul[0],
            $this->azul[1],
            $this->azul[2]
        );

        $this->Cell(
            168,
            7,
            textoPdf($titulo),
            0,
            1
        );

        $this->SetY(
            $y + 11
        );
    }

    public function campo(
        $etiqueta,
        $valor,
        $ancho = 186
    ) {
        $this->asegurarEspacio(
            13
        );
        $x = $this->GetX();
        $y = $this->GetY();

        $this->SetDrawColor(
            $this->grisLinea[0],
            $this->grisLinea[1],
            $this->grisLinea[2]
        );

        $this->SetFillColor(
            255,
            255,
            255
        );

        $this->Rect(
            $x,
            $y,
            $ancho,
            12,
            'DF'
        );

        $this->SetXY(
            $x + 3,
            $y + 1.5
        );

        $this->SetFont(
            'Arial',
            '',
            7
        );

        $this->SetTextColor(
            $this->grisTexto[0],
            $this->grisTexto[1],
            $this->grisTexto[2]
        );

        $this->Cell(
            $ancho - 6,
            3,
            textoPdf($etiqueta),
            0,
            1
        );

        $this->SetX(
            $x + 3
        );

        $this->SetFont(
            'Arial',
            'B',
            9
        );

        $this->SetTextColor(
            $this->azul[0],
            $this->azul[1],
            $this->azul[2]
        );

        $this->Cell(
            $ancho - 6,
            6,
            textoPdf($valor),
            0,
            1
        );

        $this->SetY(
            $y + 13
        );
    }

    public function camposDobles(
        $etiquetaIzquierda,
        $valorIzquierda,
        $etiquetaDerecha,
        $valorDerecha
    ) {
        $this->asegurarEspacio(
            13
        );
        $xInicial = 12;
        $yInicial = $this->GetY();

        $separacion = 4;
        $anchoCampo = (
            186 - $separacion
        ) / 2;

        $this->SetDrawColor(
            $this->grisLinea[0],
            $this->grisLinea[1],
            $this->grisLinea[2]
        );

        $this->SetFillColor(
            255,
            255,
            255
        );

        /*
         * Campo izquierdo.
         */
        $this->Rect(
            $xInicial,
            $yInicial,
            $anchoCampo,
            12,
            'DF'
        );

        $this->SetXY(
            $xInicial + 3,
            $yInicial + 1.5
        );

        $this->SetFont(
            'Arial',
            '',
            7
        );

        $this->SetTextColor(
            $this->grisTexto[0],
            $this->grisTexto[1],
            $this->grisTexto[2]
        );

        $this->Cell(
            $anchoCampo - 6,
            3,
            textoPdf(
                $etiquetaIzquierda
            ),
            0,
            1
        );

        $this->SetXY(
            $xInicial + 3,
            $yInicial + 5
        );

        $this->SetFont(
            'Arial',
            'B',
            8.5
        );

        $this->SetTextColor(
            $this->azul[0],
            $this->azul[1],
            $this->azul[2]
        );

        $this->Cell(
            $anchoCampo - 6,
            5,
            textoPdf(
                $valorIzquierda
            ),
            0,
            0
        );

        /*
         * Campo derecho.
         */
        $xDerecha =
            $xInicial +
            $anchoCampo +
            $separacion;

        $this->Rect(
            $xDerecha,
            $yInicial,
            $anchoCampo,
            12,
            'DF'
        );

        $this->SetXY(
            $xDerecha + 3,
            $yInicial + 1.5
        );

        $this->SetFont(
            'Arial',
            '',
            7
        );

        $this->SetTextColor(
            $this->grisTexto[0],
            $this->grisTexto[1],
            $this->grisTexto[2]
        );

        $this->Cell(
            $anchoCampo - 6,
            3,
            textoPdf(
                $etiquetaDerecha
            ),
            0,
            1
        );

        $this->SetXY(
            $xDerecha + 3,
            $yInicial + 5
        );

        $this->SetFont(
            'Arial',
            'B',
            8.5
        );

        $this->SetTextColor(
            $this->azul[0],
            $this->azul[1],
            $this->azul[2]
        );

        $this->Cell(
            $anchoCampo - 6,
            5,
            textoPdf(
                $valorDerecha
            ),
            0,
            0
        );

        $this->SetXY(
            $xInicial,
            $yInicial + 13
        );
    }

    public function campoMultilinea(
        $etiqueta,
        $valor,
        $alto = 16
    ) {
        $alto = max(
            12,
            (float) $alto
        );

        $this->asegurarEspacio(
            $alto + 1
        );
        $x = 12;
        $y = $this->GetY();
        $ancho = 186;

        $this->SetDrawColor(
            $this->grisLinea[0],
            $this->grisLinea[1],
            $this->grisLinea[2]
        );

        $this->SetFillColor(
            255,
            255,
            255
        );

        $this->Rect(
            $x,
            $y,
            $ancho,
            $alto,
            'DF'
        );

        $this->SetXY(
            $x + 3,
            $y + 1.5
        );

        $this->SetFont(
            'Arial',
            '',
            7
        );

        $this->SetTextColor(
            $this->grisTexto[0],
            $this->grisTexto[1],
            $this->grisTexto[2]
        );

        $this->Cell(
            $ancho - 6,
            3,
            textoPdf($etiqueta),
            0,
            1
        );

        $this->SetXY(
            $x + 3,
            $y + 5.5
        );

        $this->SetFont(
            'Arial',
            'B',
            8
        );

        $this->SetTextColor(
            $this->azul[0],
            $this->azul[1],
            $this->azul[2]
        );

        $this->MultiCell(
            $ancho - 6,
            4,
            textoPdf(
                $valor !== ''
                    ? $valor
                    : 'No aplica'
            ),
            0,
            'L'
        );

        $this->SetXY(
            $x,
            $y + $alto + 1
        );
    }

    public function bloqueFirma(
        $etiqueta,
        $firmaPreparada,
        $nombre,
        $identificacion = ''
    ) {
        $x = 12;
        $y = $this->GetY();
        $anchoBloque = 186;
        $altoBloque = 36;

        $this->asegurarEspacio(
            $altoBloque + 1
        );

        $y = $this->GetY();

        $this->SetDrawColor(
            $this->grisLinea[0],
            $this->grisLinea[1],
            $this->grisLinea[2]
        );

        $this->SetFillColor(
            255,
            255,
            255
        );

        $this->Rect(
            $x,
            $y,
            $anchoBloque,
            $altoBloque,
            'DF'
        );

        $this->SetXY(
            $x + 3,
            $y + 1.5
        );

        $this->SetFont(
            'Arial',
            '',
            7
        );

        $this->SetTextColor(
            $this->grisTexto[0],
            $this->grisTexto[1],
            $this->grisTexto[2]
        );

        $this->Cell(
            $anchoBloque - 6,
            3,
            textoPdf($etiqueta),
            0,
            1
        );

        if (
            is_array($firmaPreparada) &&
            isset(
                $firmaPreparada['ruta'],
                $firmaPreparada['ancho'],
                $firmaPreparada['alto']
            ) &&
            is_file(
                $firmaPreparada['ruta']
            )
        ) {
            $anchoOriginal = (float) (
                $firmaPreparada['ancho']
            );

            $altoOriginal = (float) (
                $firmaPreparada['alto']
            );

            $anchoMaximo = 52;
            $altoMaximo = 20;

            $escala = min(
                $anchoMaximo /
                    $anchoOriginal,
                $altoMaximo /
                    $altoOriginal
            );

            $anchoFirma =
                $anchoOriginal *
                $escala;

            $altoFirma =
                $altoOriginal *
                $escala;

            $xFirma =
                $x +
                (
                    $anchoBloque -
                    $anchoFirma
                ) / 2;

            $yFirma =
                $y +
                5;

            $this->Image(
                $firmaPreparada['ruta'],
                $xFirma,
                $yFirma,
                $anchoFirma,
                $altoFirma,
                'PNG'
            );
        } else {
            $this->SetXY(
                $x + 3,
                $y + 12
            );

            $this->SetFont(
                'Arial',
                'I',
                8
            );

            $this->SetTextColor(
                120,
                130,
                140
            );

            $this->Cell(
                $anchoBloque - 6,
                5,
                textoPdf(
                    'Firma no disponible'
                ),
                0,
                1,
                'C'
            );
        }

        $this->SetDrawColor(
            90,
            105,
            120
        );

        $this->Line(
            $x + 55,
            $y + 27,
            $x + 131,
            $y + 27
        );

        $this->SetXY(
            $x + 35,
            $y + 28
        );

        $this->SetFont(
            'Arial',
            'B',
            7.5
        );

        $this->SetTextColor(
            $this->azul[0],
            $this->azul[1],
            $this->azul[2]
        );

        $this->Cell(
            116,
            4,
            textoPdf($nombre),
            0,
            1,
            'C'
        );

        if (
            trim(
                (string) $identificacion
            ) !== ''
        ) {
            $this->SetX(
                $x + 35
            );

            $this->SetFont(
                'Arial',
                '',
                7
            );

            $this->Cell(
                116,
                3,
                textoPdf(
                    'Identificación: ' .
                        $identificacion
                ),
                0,
                1,
                'C'
            );
        }

        $this->SetXY(
            $x,
            $y + $altoBloque + 1
        );
    }


    public function Ellipse(
        $x,
        $y,
        $w,
        $h,
        $style = 'F'
    ) {
        $k = $this->k;
        $hp = $this->h;

        $op = 'S';

        if ($style === 'F') {
            $op = 'f';
        } elseif (
            $style === 'FD' ||
            $style === 'DF'
        ) {
            $op = 'B';
        }

        $lx = 4 / 3 * (sqrt(2) - 1) * ($w / 2);
        $ly = 4 / 3 * (sqrt(2) - 1) * ($h / 2);

        $cx = $x + ($w / 2);
        $cy = $y + ($h / 2);

        $rx = $w / 2;
        $ry = $h / 2;

        $this->_out(
            sprintf(
                '%.2F %.2F m',
                ($cx + $rx) * $k,
                ($hp - $cy) * $k
            )
        );

        $this->_out(
            sprintf(
                '%.2F %.2F %.2F %.2F %.2F %.2F c',
                ($cx + $rx) * $k,
                ($hp - ($cy - $ly)) * $k,
                ($cx + $lx) * $k,
                ($hp - ($cy - $ry)) * $k,
                $cx * $k,
                ($hp - ($cy - $ry)) * $k
            )
        );

        $this->_out(
            sprintf(
                '%.2F %.2F %.2F %.2F %.2F %.2F c',
                ($cx - $lx) * $k,
                ($hp - ($cy - $ry)) * $k,
                ($cx - $rx) * $k,
                ($hp - ($cy - $ly)) * $k,
                ($cx - $rx) * $k,
                ($hp - $cy) * $k
            )
        );

        $this->_out(
            sprintf(
                '%.2F %.2F %.2F %.2F %.2F %.2F c',
                ($cx - $rx) * $k,
                ($hp - ($cy + $ly)) * $k,
                ($cx - $lx) * $k,
                ($hp - ($cy + $ry)) * $k,
                $cx * $k,
                ($hp - ($cy + $ry)) * $k
            )
        );

        $this->_out(
            sprintf(
                '%.2F %.2F %.2F %.2F %.2F %.2F c %s',
                ($cx + $lx) * $k,
                ($hp - ($cy + $ry)) * $k,
                ($cx + $rx) * $k,
                ($hp - ($cy + $ly)) * $k,
                ($cx + $rx) * $k,
                ($hp - $cy) * $k,
                $op
            )
        );
    }

    public function RoundedRectSimple(
        $x,
        $y,
        $w,
        $h,
        $r
    ) {
        /*
         * Primera propuesta:
         * rectángulo simple compatible con FPDF.
         */
        $this->Rect(
            $x,
            $y,
            $w,
            $h,
            'F'
        );
    }
}

/*
 * Consultar exclusivamente la versión solicitada.
 */
$sqlExpediente = "
    SELECT
        b.PK_brigadista,
        b.FK_persona,
        b.numero_version,
        ee.nombre_estado AS estado_expediente,
        b.es_version_actual,
        b.nombres_completos,
        b.identificacion,
        b.area_trabajo,
        b.cargo_actual,
        DATE_FORMAT(
            b.fecha_ingreso_brigada,
            '%d/%m/%Y'
        ) AS fecha_ingreso_brigada,
        b.antiguedad_empresa,
        b.telefono_contacto,
        gs.tipo_sangre AS grupo_sanguineo,
        b.tiene_experiencia,
        b.exp_organizacion,
        b.exp_areas_otra,
        rb.nombre_rol,
        b.lider_ha_liderado,
        b.form_recibida_otra,
        b.acepta_proteccion_datos,
        DATE_FORMAT(
            b.fc_aceptacion_datos,
            '%d/%m/%Y %H:%i'
        ) AS fecha_aceptacion_datos,
        b.acepta_declaracion,
        DATE_FORMAT(
            b.fc_aceptacion_declaracion,
            '%d/%m/%Y %H:%i'
        ) AS fecha_aceptacion_declaracion,
        b.firma_trabajador,
        ce.nombre_contacto,
        ce.parentesco,
        ce.telefono_emergencia,
        ep.estado AS estado_participacion,
        vh.responsable_hse,
        vh.observacion_hse,
        vh.firma_hse,
        DATE_FORMAT(
            vh.fc_registro,
            '%d/%m/%Y %H:%i'
        ) AS fecha_validacion_hse
    FROM hse_brigadista AS b
    INNER JOIN cat_estado_expediente AS ee
        ON ee.PK_estado_expediente =
            b.FK_estado_expediente
    INNER JOIN cat_grupo_sanguineo AS gs
        ON gs.PK_grupo_sang =
            b.FK_grupo_sanguineo
    INNER JOIN cat_rol_brigada AS rb
        ON rb.PK_rol_brigada =
            b.FK_rol_brigada
    INNER JOIN hse_contacto_emergencia AS ce
        ON ce.FK_brigadista =
            b.PK_brigadista
    LEFT JOIN hse_validacion_hse AS vh
        ON vh.FK_brigadista =
            b.PK_brigadista
    LEFT JOIN cat_estado_participacion AS ep
        ON ep.PK_estado_part =
            vh.FK_estado_participacion
    WHERE b.PK_brigadista = ?
    LIMIT 1
";

$stmtExpediente = mysqli_prepare(
    $conBrigadistas,
    $sqlExpediente
);

if (!$stmtExpediente) {
    cerrarPdfConError(
        $conBrigadistas,
        'No fue posible preparar el expediente.'
    );
}

mysqli_stmt_bind_param(
    $stmtExpediente,
    'i',
    $idBrigadista
);

if (
    !mysqli_stmt_execute(
        $stmtExpediente
    )
) {
    mysqli_stmt_close(
        $stmtExpediente
    );

    cerrarPdfConError(
        $conBrigadistas,
        'No fue posible consultar el expediente.'
    );
}

$resultadoExpediente =
    mysqli_stmt_get_result(
        $stmtExpediente
    );

$expediente = mysqli_fetch_assoc(
    $resultadoExpediente
);

mysqli_stmt_close(
    $stmtExpediente
);

if (!$expediente) {
    cerrarPdfConError(
        $conBrigadistas,
        'El expediente solicitado no existe.',
        404
    );
}

$areasExperiencia = array();

$sqlAreas = "
    SELECT
        ae.area
    FROM hse_brigadista_experiencia AS be
    INNER JOIN cat_area_experiencia AS ae
        ON ae.PK_area_exp =
            be.FK_area_exp
    WHERE be.FK_brigadista = ?
    ORDER BY ae.PK_area_exp
";

$stmtAreas = mysqli_prepare(
    $conBrigadistas,
    $sqlAreas
);

if (!$stmtAreas) {
    cerrarPdfConError(
        $conBrigadistas,
        'No fue posible preparar las áreas de experiencia.'
    );
}

mysqli_stmt_bind_param(
    $stmtAreas,
    'i',
    $idBrigadista
);

if (!mysqli_stmt_execute($stmtAreas)) {
    mysqli_stmt_close(
        $stmtAreas
    );

    cerrarPdfConError(
        $conBrigadistas,
        'No fue posible consultar las áreas de experiencia.'
    );
}

$resultadoAreas = mysqli_stmt_get_result(
    $stmtAreas
);

while (
    $filaArea = mysqli_fetch_assoc(
        $resultadoAreas
    )
) {
    $areasExperiencia[] = trim(
        (string) $filaArea['area']
    );
}

mysqli_stmt_close(
    $stmtAreas
);

$formaciones = array();

$sqlFormaciones = "
    SELECT
        tf.formacion
    FROM hse_brigadista_formacion AS bf
    INNER JOIN cat_tipo_formacion AS tf
        ON tf.PK_tipo_form =
            bf.FK_tipo_form
    WHERE bf.FK_brigadista = ?
    ORDER BY tf.PK_tipo_form
";

$stmtFormaciones = mysqli_prepare(
    $conBrigadistas,
    $sqlFormaciones
);

if (!$stmtFormaciones) {
    cerrarPdfConError(
        $conBrigadistas,
        'No fue posible preparar la formación.'
    );
}

mysqli_stmt_bind_param(
    $stmtFormaciones,
    'i',
    $idBrigadista
);

if (
    !mysqli_stmt_execute(
        $stmtFormaciones
    )
) {
    mysqli_stmt_close(
        $stmtFormaciones
    );

    cerrarPdfConError(
        $conBrigadistas,
        'No fue posible consultar la formación.'
    );
}

$resultadoFormaciones =
    mysqli_stmt_get_result(
        $stmtFormaciones
    );

while (
    $filaFormacion =
    mysqli_fetch_assoc(
        $resultadoFormaciones
    )
) {
    $formaciones[] = trim(
        (string) $filaFormacion['formacion']
    );
}

mysqli_stmt_close(
    $stmtFormaciones
);

mysqli_close(
    $conBrigadistas
);

/*
 * Preparar valores descriptivos para el PDF.
 */
$tieneExperiencia = (
    (int) (
        $expediente['tiene_experiencia'] ?? 0
    )
) === 1;

$textoTieneExperiencia = $tieneExperiencia
    ? 'Sí'
    : 'No';

$textoOrganizacion = $tieneExperiencia
    ? trim(
        (string) (
            $expediente['exp_organizacion'] ?? ''
        )
    )
    : 'No aplica';

if ($textoOrganizacion === '') {
    $textoOrganizacion = 'No aplica';
}

$textoAreasExperiencia = (
    $tieneExperiencia &&
    count($areasExperiencia) > 0
)
    ? implode(' · ', $areasExperiencia)
    : 'No aplica';

$textoOtraArea = trim(
    (string) (
        $expediente['exp_areas_otra'] ?? ''
    )
);

if ($textoOtraArea === '') {
    $textoOtraArea = 'No aplica';
}

$liderHaLiderado =
    $expediente['lider_ha_liderado'] ?? null;

if ($liderHaLiderado === null) {
    $textoLiderHaLiderado = 'No aplica';
} else {
    $textoLiderHaLiderado =
        (int) $liderHaLiderado === 1
        ? 'Sí'
        : 'No';
}

$textoFormaciones = count($formaciones) > 0
    ? implode(' · ', $formaciones)
    : 'Ninguna';

$textoOtraFormacion = trim(
    (string) (
        $expediente['form_recibida_otra'] ?? ''
    )
);

if ($textoOtraFormacion === '') {
    $textoOtraFormacion = 'No aplica';
}

$textoFormacionCompleta =
    $textoFormaciones .
    "\n" .
    'Otra formación: ' .
    $textoOtraFormacion;

$aceptaProteccionDatos =
    (int) (
        $expediente['acepta_proteccion_datos'] ?? 0
    ) === 1;

$textoAceptacionDatos =
    $aceptaProteccionDatos
    ? 'Aceptación registrada'
    : 'Aceptación no registrada';

$fechaAceptacionDatos = trim(
    (string) (
        $expediente['fecha_aceptacion_datos'] ?? ''
    )
);

if ($fechaAceptacionDatos === '') {
    $fechaAceptacionDatos =
        'No disponible';
}

$aceptaDeclaracion =
    (int) (
        $expediente['acepta_declaracion'] ?? 0
    ) === 1;

$textoAceptacionDeclaracion =
    $aceptaDeclaracion
    ? 'Declaración aceptada'
    : 'Declaración no aceptada';

$fechaAceptacionDeclaracion = trim(
    (string) (
        $expediente['fecha_aceptacion_declaracion'] ?? ''
    )
);

if ($fechaAceptacionDeclaracion === '') {
    $fechaAceptacionDeclaracion =
        'No disponible';
}

/*
 * Preparar los valores de la validación HSE.
 */
$textoEstadoParticipacion = trim(
    (string) (
        $expediente['estado_participacion'] ?? ''
    )
);

if ($textoEstadoParticipacion === '') {
    $textoEstadoParticipacion =
        'Pendiente';
}

$textoResponsableHse = trim(
    (string) (
        $expediente['responsable_hse'] ?? ''
    )
);

if ($textoResponsableHse === '') {
    $textoResponsableHse =
        'No disponible';
}

$textoObservacionHse = trim(
    (string) (
        $expediente['observacion_hse'] ?? ''
    )
);

if ($textoObservacionHse === '') {
    $textoObservacionHse =
        'Sin observaciones';
}

$textoFechaValidacionHse = trim(
    (string) (
        $expediente['fecha_validacion_hse'] ?? ''
    )
);

if ($textoFechaValidacionHse === '') {
    $textoFechaValidacionHse =
        'No disponible';
}


/*
 * Resolver la firma histórica del trabajador.
 *
 * No se utiliza directamente la ruta recibida
 * desde la base.
 */
$rutaFirmaTrabajador =
    resolverRutaHistoricaFirma(
        $expediente['firma_trabajador'] ?? '',
        $rutaArchivosBrigadistas,
        'firma_trabajador.png'
    );

$firmaTrabajadorPdf =
    prepararFirmaParaPdf(
        $rutaFirmaTrabajador
    );
/*
 * Resolver la firma histórica del responsable HSE.
 *
 * La ruta se reconstruye usando la persona y la
 * versión del expediente. No se utiliza directamente
 * la ruta almacenada en la base.
 */
$rutaFirmaHse = resolverRutaHistoricaFirma(
    $expediente['firma_hse'] ?? '',
    $rutaArchivosBrigadistas,
    'firma_hse.png'
);

$firmaHsePdf = prepararFirmaParaPdf(
    $rutaFirmaHse
);



$pdf = new PdfHojaVidaBrigadista(
    'P',
    'mm',
    'A4'
);

$estadoExpediente = strtoupper(
    trim(
        (string) (
            $expediente['estado_expediente'] ?? ''
        )
    )
);

$estadoParticipacion = trim(
    (string) (
        $expediente['estado_participacion'] ?? 'Pendiente'
    )
);

$textoEncabezadoExpediente =
    'EXPEDIENTE ' .
    (int) $expediente['PK_brigadista'] .
    ' · V' .
    (int) $expediente['numero_version'];

if ($estadoExpediente === 'BORRADOR') {
    $textoEncabezadoEstado =
        'BORRADOR · DOCUMENTO NO DEFINITIVO';
} else {
    $textoEncabezadoEstado =
        $estadoExpediente .
        ' · ' .
        strtoupper(
            $estadoParticipacion
        );
}

$pdf->establecerEncabezadoExpediente(
    $textoEncabezadoExpediente,
    $textoEncabezadoEstado
);

$pdf->AliasNbPages();

$pdf->SetMargins(
    12,
    60,
    12
);

$pdf->SetAutoPageBreak(
    true,
    20
);

$pdf->AddPage();

$pdf->tituloSeccion(
    'I.',
    'IDENTIFICACIÓN DEL TRABAJADOR'
);

$pdf->campo(
    'Nombres completos',
    $expediente['nombres_completos']
);

$pdf->camposDobles(
    'Identificación',
    $expediente['identificacion'],
    'Área de trabajo',
    $expediente['area_trabajo']
);

$pdf->campo(
    'Cargo actual',
    $expediente['cargo_actual']
);

$pdf->camposDobles(
    'Fecha de ingreso o designación',
    $expediente['fecha_ingreso_brigada'],
    'Antigüedad en la empresa',
    $expediente['antiguedad_empresa']
);

$pdf->campo(
    'Teléfono de contacto',
    $expediente['telefono_contacto']
);

$pdf->tituloSeccion(
    'II.',
    'CONTACTO DE EMERGENCIA'
);

$pdf->campo(
    'Nombre completo del contacto',
    $expediente['nombre_contacto']
);

$pdf->camposDobles(
    'Parentesco',
    $expediente['parentesco'],
    'Teléfono de emergencia',
    $expediente['telefono_emergencia']
);

$pdf->tituloSeccion(
    'III.',
    'INFORMACIÓN PARA RESPUESTA A EMERGENCIAS'
);

$pdf->campo(
    'Grupo y factor sanguíneo',
    $expediente['grupo_sanguineo']
);

$pdf->tituloSeccion(
    'IV.',
    'EXPERIENCIA PREVIA EN BRIGADAS'
);

$pdf->camposDobles(
    '¿Ha participado anteriormente?',
    $textoTieneExperiencia,
    'Última organización o empresa',
    $textoOrganizacion
);

$pdf->camposDobles(
    'Áreas de experiencia',
    $textoAreasExperiencia,
    'Otra área de experiencia',
    $textoOtraArea
);

$pdf->tituloSeccion(
    'V.',
    'ROL DENTRO DE LA BRIGADA'
);

$pdf->camposDobles(
    'Rol asignado',
    $expediente['nombre_rol'],
    '¿Ha liderado simulacros o emergencias?',
    $textoLiderHaLiderado
);



$pdf->AddPage();

$pdf->tituloSeccion(
    'VI.',
    'FORMACIÓN RECIBIDA'
);

$pdf->campoMultilinea(
    'Formación recibida',
    $textoFormacionCompleta,
    21
);

$pdf->tituloSeccion(
    'VII.',
    'PROTECCIÓN DE DATOS'
);

$pdf->campoMultilinea(
    'Protección de datos personales',
    'La información registrada en esta Hoja de Vida será utilizada para la gestión de la Brigada de Emergencia Integral y para los procesos internos relacionados con la respuesta ante emergencias.',
    22
);

$pdf->camposDobles(
    'Estado de aceptación',
    $textoAceptacionDatos,
    'Fecha de aceptación',
    $fechaAceptacionDatos
);

$pdf->tituloSeccion(
    'VIII.',
    'DECLARACIÓN DEL BRIGADISTA'
);

$pdf->campoMultilinea(
    'Declaración del brigadista',
    'Declaro que la información registrada en esta Hoja de Vida es verdadera y se encuentra actualizada. Confirmo que mi participación en la Brigada de Emergencia Integral es voluntaria y me comprometo a participar en capacitaciones, simulacros y actividades de preparación y respuesta ante emergencias.',
    30
);

$pdf->camposDobles(
    'Estado de la declaración',
    $textoAceptacionDeclaracion,
    'Fecha de aceptación',
    $fechaAceptacionDeclaracion
);

/*
 * La tercera página se reserva para las firmas
 * históricas y la validación HSE completa.
 */
$pdf->AddPage();

$pdf->tituloSeccion(
    'IX.',
    'FIRMA DEL TRABAJADOR'
);

$pdf->bloqueFirma(
    'Firma histórica del brigadista',
    $firmaTrabajadorPdf,
    $expediente['nombres_completos'],
    $expediente['identificacion']
);

$pdf->tituloSeccion(
    'X.',
    'VALIDACIÓN HSE'
);

$pdf->camposDobles(
    'Estado de participación',
    $textoEstadoParticipacion,
    'Fecha de validación HSE',
    $textoFechaValidacionHse
);

$pdf->campo(
    'Responsable HSE',
    $textoResponsableHse
);

$pdf->campoMultilinea(
    'Observación HSE',
    $textoObservacionHse,
    17
);

$pdf->bloqueFirma(
    'Firma histórica del responsable HSE',
    $firmaHsePdf,
    $textoResponsableHse
);

$destinoPdf =
    $modoPdf === 'descargar'
    ? 'D'
    : 'I';

$nombreArchivoPdf =
    'EC-HSE-F-59_Brigadista_' .
    (int) $expediente['PK_brigadista'] .
    '_V' .
    (int) $expediente['numero_version'] .
    '.pdf';

$pdf->Output(
    $destinoPdf,
    $nombreArchivoPdf
);

if (
    is_array($firmaTrabajadorPdf) &&
    isset($firmaTrabajadorPdf['ruta'])
) {
    @unlink(
        $firmaTrabajadorPdf['ruta']
    );
}

if (
    is_array($firmaHsePdf) &&
    isset($firmaHsePdf['ruta'])
) {
    @unlink(
        $firmaHsePdf['ruta']
    );
}
