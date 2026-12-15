<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

/**
 * Responder mediante JSON y finalizar.
 */
function responderJson(
    bool $error,
    string $mensaje,
    array $datos = array(),
    int $codigoHttp = 200
): void {
    http_response_code($codigoHttp);

    echo json_encode(
        array(
            'err' => $error,
            'mensaje' => $mensaje,
            'datos' => $datos
        ),
        JSON_UNESCAPED_UNICODE
    );

    exit();
}

/**
 * Generar un identificador UUID versión 4.
 */
function generarUuidV4(): string
{
    $datos = random_bytes(16);

    $datos[6] = chr(
        (ord($datos[6]) & 0x0f) | 0x40
    );

    $datos[8] = chr(
        (ord($datos[8]) & 0x3f) | 0x80
    );

    return vsprintf(
        '%s%s-%s-%s-%s-%s%s%s',
        str_split(bin2hex($datos), 4)
    );
}

/**
 * Convertir una lista en IDs enteros únicos.
 */
function normalizarIds($valores): array
{
    if (!is_array($valores)) {
        return array();
    }

    $resultado = array();

    foreach ($valores as $valor) {
        $id = filter_var(
            $valor,
            FILTER_VALIDATE_INT
        );

        if ($id !== false && $id > 0) {
            $resultado[] = (int) $id;
        }
    }

    return array_values(
        array_unique($resultado)
    );
}

/**
 * Cerrar las conexiones abiertas.
 */
function cerrarConexiones(
    $conRoles = null,
    $conBrigadistas = null
): void {
    if ($conRoles instanceof mysqli) {
        mysqli_close($conRoles);
    }

    if ($conBrigadistas instanceof mysqli) {
        mysqli_close($conBrigadistas);
    }
}

/**
 * Eliminar un archivo temporal si existe.
 */
function eliminarArchivoTemporal(
    ?string $rutaArchivo
): void {
    if (
        $rutaArchivo !== null &&
        $rutaArchivo !== '' &&
        is_file($rutaArchivo)
    ) {
        if (!unlink($rutaArchivo)) {
            error_log(
                'No fue posible eliminar el archivo temporal: ' .
                    $rutaArchivo
            );
        }
    }
}

/**
 * Eliminar directorios vacíos creados para el expediente.
 *
 * La función se detiene al llegar al directorio base
 * de Brigadistas y nunca elimina ese directorio.
 */
function eliminarDirectoriosVacios(
    ?string $directorioInicial,
    string $directorioBase
): void {
    if (
        $directorioInicial === null ||
        $directorioInicial === ''
    ) {
        return;
    }

    $directorioActual = realpath(
        $directorioInicial
    );

    $baseReal = realpath(
        $directorioBase
    );

    if (
        $directorioActual === false ||
        $baseReal === false
    ) {
        return;
    }

    $baseNormalizada = rtrim(
        str_replace('\\', '/', $baseReal),
        '/'
    );

    while ($directorioActual !== false) {
        $actualNormalizado = rtrim(
            str_replace('\\', '/', $directorioActual),
            '/'
        );

        if (
            $actualNormalizado === $baseNormalizada ||
            strpos(
                $actualNormalizado . '/',
                $baseNormalizada . '/'
            ) !== 0
        ) {
            break;
        }

        $contenido = scandir(
            $directorioActual
        );

        if (
            $contenido === false ||
            count($contenido) > 2
        ) {
            break;
        }

        $directorioPadre = dirname(
            $directorioActual
        );

        if (!rmdir($directorioActual)) {
            break;
        }

        $directorioActual = realpath(
            $directorioPadre
        );
    }
}

/**
 * Validar y copiar la firma del trabajador.
 *
 * Devuelve la ruta relativa que se guardará
 * en la base de Brigadistas.
 */
function copiarFirmaHistorica(
    string $referenciaFirma,
    string $identificacion,
    int $numeroVersion,
    string $rutaFirmasRoles,
    string $rutaArchivosBrigadistas,
    ?string &$rutaFisicaCopiada,
    ?string &$directorioVersionCreado,
    string $nombreDestino = 'firma_trabajador.png'
): string {
    $nombresDestinoPermitidos = array(
        'firma_trabajador.png',
        'firma_hse.png'
    );

    if (
        !in_array(
            $nombreDestino,
            $nombresDestinoPermitidos,
            true
        )
    ) {
        throw new RuntimeException(
            'El nombre de destino de la firma no es válido.'
        );
    }
    $referenciaFirma = trim(
        str_replace(
            '\\',
            '/',
            $referenciaFirma
        )
    );

    if (
        $referenciaFirma === '' ||
        strcasecmp($referenciaFirma, 'N/A') === 0
    ) {
        throw new DomainException(
            'El colaborador no tiene una firma disponible en Roles.'
        );
    }

    /*
     * Usar únicamente el nombre del archivo.
     * Se descarta cualquier ../firmas/ recibido desde Roles.
     */
    $nombreArchivo = basename(
        $referenciaFirma
    );

    if (
        $nombreArchivo === '' ||
        !preg_match(
            '/^[A-Za-z0-9._-]+\.png$/i',
            $nombreArchivo
        )
    ) {
        throw new DomainException(
            'La referencia de firma en Roles no es válida.'
        );
    }

    $origenBaseReal = realpath(
        $rutaFirmasRoles
    );

    if (
        $origenBaseReal === false ||
        !is_dir($origenBaseReal) ||
        !is_readable($origenBaseReal)
    ) {
        throw new RuntimeException(
            'La carpeta de firmas de Roles no está disponible.'
        );
    }

    $rutaOrigen = $origenBaseReal .
        DIRECTORY_SEPARATOR .
        $nombreArchivo;

    $rutaOrigenReal = realpath(
        $rutaOrigen
    );

    if (
        $rutaOrigenReal === false ||
        !is_file($rutaOrigenReal) ||
        !is_readable($rutaOrigenReal)
    ) {
        throw new DomainException(
            'No fue posible localizar la firma del colaborador.'
        );
    }

    $origenNormalizado = rtrim(
        str_replace('\\', '/', $origenBaseReal),
        '/'
    );

    $archivoNormalizado = str_replace(
        '\\',
        '/',
        $rutaOrigenReal
    );

    if (
        strpos(
            $archivoNormalizado,
            $origenNormalizado . '/'
        ) !== 0
    ) {
        throw new RuntimeException(
            'La firma se encuentra fuera de la carpeta autorizada.'
        );
    }

    /*
     * Límite inicial de 5 MB.
     */
    $tamanoArchivo = filesize(
        $rutaOrigenReal
    );

    if (
        $tamanoArchivo === false ||
        $tamanoArchivo <= 0 ||
        $tamanoArchivo > 5 * 1024 * 1024
    ) {
        throw new DomainException(
            'El tamaño de la firma no es válido.'
        );
    }

    $finfo = new finfo(
        FILEINFO_MIME_TYPE
    );

    $mime = $finfo->file(
        $rutaOrigenReal
    );

    if ($mime !== 'image/png') {
        throw new DomainException(
            'La firma no corresponde a una imagen PNG válida.'
        );
    }

    if (
        !is_dir($rutaArchivosBrigadistas) &&
        !mkdir(
            $rutaArchivosBrigadistas,
            0755,
            true
        ) &&
        !is_dir($rutaArchivosBrigadistas)
    ) {
        throw new RuntimeException(
            'No fue posible crear el almacenamiento de Brigadistas.'
        );
    }

    $directorioPersona =
        rtrim(
            $rutaArchivosBrigadistas,
            '/\\'
        ) .
        DIRECTORY_SEPARATOR .
        $identificacion;

    $directorioVersionCreado =
        $directorioPersona .
        DIRECTORY_SEPARATOR .
        'version_' .
        $numeroVersion;

    if (
        !is_dir($directorioVersionCreado) &&
        !mkdir(
            $directorioVersionCreado,
            0755,
            true
        ) &&
        !is_dir($directorioVersionCreado)
    ) {
        throw new RuntimeException(
            'No fue posible crear la carpeta del expediente.'
        );
    }


    $rutaFisicaCopiada =
        $directorioVersionCreado .
        DIRECTORY_SEPARATOR .
        $nombreDestino;

    if (
        file_exists($rutaFisicaCopiada) ||
        !copy(
            $rutaOrigenReal,
            $rutaFisicaCopiada
        )
    ) {
        throw new RuntimeException(
            'No fue posible copiar la firma del trabajador.'
        );
    }

    /*
     * Validar nuevamente la copia.
     */
    $mimeCopia = $finfo->file(
        $rutaFisicaCopiada
    );

    if ($mimeCopia !== 'image/png') {
        eliminarArchivoTemporal(
            $rutaFisicaCopiada
        );

        throw new RuntimeException(
            'La copia histórica de la firma no es válida.'
        );
    }

    return
        '../FILES/BRIGADISTAS/' .
        rawurlencode($identificacion) .
        '/version_' .
        $numeroVersion .
        '/' .
        $nombreDestino;
}

/*
 * Validar sesión.
 */
if (
    !isset($_SESSION['user']) ||
    empty($_SESSION['user'])
) {
    responderJson(
        true,
        'La sesión no es válida.',
        array(),
        401
    );
}

$usuarioSesion = trim(
    (string) (
        $_SESSION['user']['username'] ?? ''
    )
);

$rolSesion = (int) (
    $_SESSION['user']['rol'] ?? 0
);

$identificacionSesion = trim(
    (string) (
        $_SESSION['user']['identificacion'] ?? ''
    )
);

if (
    $usuarioSesion === '' ||
    $rolSesion < 1 ||
    $rolSesion > 7 ||
    !preg_match(
        '/^[0-9]{10}$/',
        $identificacionSesion
    )
) {
    responderJson(
        true,
        'No tiene permisos para esta operación.',
        array(),
        403
    );
}

/*
 * Solo aceptar POST.
 */
if (
    !isset($_SERVER['REQUEST_METHOD']) ||
    $_SERVER['REQUEST_METHOD'] !== 'POST'
) {
    responderJson(
        true,
        'Método de solicitud no permitido.',
        array(),
        405
    );
}

/*
 * Obtener JSON enviado por el navegador.
 */
$contenido = file_get_contents('php://input');

$datos = json_decode(
    $contenido,
    true
);

if (
    !is_array($datos) ||
    json_last_error() !== JSON_ERROR_NONE
) {
    responderJson(
        true,
        'Los datos enviados no son válidos.',
        array(),
        400
    );
}

/*
 * Modo de prueba transaccional.
 *
 * Si recibe modo_prueba = 1, ejecutará todas las
 * validaciones e inserciones, pero terminará con ROLLBACK.
 */
$modoPrueba = (
    isset($datos['modo_prueba']) &&
    (int) $datos['modo_prueba'] === 1
);

/*
 * Recibir valores principales.
 */
$referenciaPersona = trim(
    (string) (
        $datos['referencia_persona'] ?? ''
    )
);

$identificacion = trim(
    (string) (
        $datos['identificacion'] ?? ''
    )
);

$telefonoContacto = trim(
    (string) (
        $datos['telefono_contacto'] ?? ''
    )
);

if (
    !preg_match(
        '/^[0-9]{7,15}$/',
        $telefonoContacto
    )
) {
    responderJson(
        true,
        'Ingrese un teléfono de contacto válido de 7 a 15 dígitos.',
        array(),
        400
    );
}

$idAreaTrabajo = (int) (
    $datos['FK_area_trabajo'] ?? 0
);

$fechaIngresoBrigada = trim(
    (string) (
        $datos['fecha_ingreso_brigada'] ?? ''
    )
);

$antiguedadEmpresa = trim(
    (string) (
        $datos['antiguedad_empresa'] ?? ''
    )
);

$idGrupoSanguineo = (int) (
    $datos['FK_grupo_sanguineo'] ?? 0
);

$tieneExperiencia = (int) (
    $datos['tiene_experiencia'] ?? -1
);

$expOrganizacion = isset(
    $datos['exp_organizacion']
)
    ? trim(
        (string) $datos['exp_organizacion']
    )
    : null;

$expAreasOtra = isset(
    $datos['exp_areas_otra']
)
    ? trim(
        (string) $datos['exp_areas_otra']
    )
    : null;

$idRolBrigada = (int) (
    $datos['FK_rol_brigada'] ?? 0
);

$liderHaLiderado =
    $datos['lider_ha_liderado'] ?? null;

$formRecibidaOtra = isset(
    $datos['form_recibida_otra']
)
    ? trim(
        (string) $datos['form_recibida_otra']
    )
    : null;

$aceptaDatos = (int) (
    $datos['acepta_proteccion_datos'] ?? 0
);

$aceptaDeclaracion = (int) (
    $datos['acepta_declaracion'] ?? 0
);

$areasExperiencia = normalizarIds(
    $datos['areas_experiencia'] ?? array()
);

$tiposFormacion = normalizarIds(
    $datos['tipos_formacion'] ?? array()
);

/*
 * Decisión y observación HSE.
 *
 * 1 = Aprobado
 * 2 = No aprobado
 * 3 = Pendiente
 */
$idEstadoParticipacion = (int) (
    $datos['FK_estado_participacion'] ?? 3
);

$observacionHse = isset(
    $datos['observacion_hse']
)
    ? trim(
        (string) $datos['observacion_hse']
    )
    : null;

$firmaHseDisponibleCliente = (int) (
    $datos['firma_hse_disponible'] ?? 0
);

$puedeValidarHseCliente = (int) (
    $datos['puede_validar_hse'] ?? 0
);

/*
 * Contacto de emergencia.
 */
$contacto = $datos['contacto_emergencia']
    ?? array();

$nombreContacto = trim(
    (string) (
        $contacto['nombre'] ?? ''
    )
);

$parentesco = trim(
    (string) (
        $contacto['parentesco'] ?? ''
    )
);

$telefonoEmergencia = trim(
    (string) (
        $contacto['telefono'] ?? ''
    )
);

/*
 * Validaciones básicas.
 */
if (
    !preg_match('/^[0-9]{10}$/', $identificacion) ||
    $referenciaPersona === '' ||
    $referenciaPersona !== $identificacion
) {
    responderJson(
        true,
        'La identificación del colaborador no es válida.',
        array(),
        400
    );
}

if (
    $idAreaTrabajo <= 0 ||
    $idGrupoSanguineo <= 0 ||
    $idRolBrigada <= 0
) {
    responderJson(
        true,
        'Seleccione opciones válidas en el formulario.',
        array(),
        400
    );
}

$fechaValida = DateTime::createFromFormat(
    'Y-m-d',
    $fechaIngresoBrigada
);

if (
    !$fechaValida ||
    $fechaValida->format('Y-m-d') !==
    $fechaIngresoBrigada
) {
    responderJson(
        true,
        'La fecha de ingreso a la brigada no es válida.',
        array(),
        400
    );
}

$antiguedadesPermitidas = array(
    'Menos de 1 año',
    '1 a 3 años',
    'Más de 3 años'
);

if (
    !in_array(
        $antiguedadEmpresa,
        $antiguedadesPermitidas,
        true
    )
) {
    responderJson(
        true,
        'La antigüedad seleccionada no es válida.',
        array(),
        400
    );
}

if (
    $nombreContacto === '' ||
    mb_strlen($nombreContacto) > 200 ||
    $parentesco === '' ||
    mb_strlen($parentesco) > 50 ||
    !preg_match(
        '/^[0-9]{7,15}$/',
        $telefonoEmergencia
    )
) {
    responderJson(
        true,
        'Complete correctamente el contacto de emergencia.',
        array(),
        400
    );
}

if (
    $tieneExperiencia !== 0 &&
    $tieneExperiencia !== 1
) {
    responderJson(
        true,
        'La respuesta de experiencia previa no es válida.',
        array(),
        400
    );
}

if (
    $aceptaDatos !== 1 ||
    $aceptaDeclaracion !== 1
) {
    responderJson(
        true,
        'Debe aceptar la protección de datos y la declaración.',
        array(),
        400
    );
}

/*
 * Aplicar reglas condicionales de experiencia.
 */
if ($tieneExperiencia === 0) {
    $expOrganizacion = null;
    $expAreasOtra = null;
    $areasExperiencia = array();
} else {
    if (count($areasExperiencia) === 0) {
        responderJson(
            true,
            'Seleccione al menos un área de experiencia.',
            array(),
            400
        );
    }

    if (
        $expOrganizacion !== null &&
        mb_strlen($expOrganizacion) > 200
    ) {
        responderJson(
            true,
            'La organización anterior no es válida.',
            array(),
            400
        );
    }
}

/*
 * Aplicar reglas del rol.
 */
if ($idRolBrigada === 2) {
    if (
        $liderHaLiderado !== 0 &&
        $liderHaLiderado !== 1 &&
        $liderHaLiderado !== '0' &&
        $liderHaLiderado !== '1'
    ) {
        responderJson(
            true,
            'Indique si ha liderado simulacros o emergencias.',
            array(),
            400
        );
    }

    $liderHaLiderado =
        (int) $liderHaLiderado;
} else {
    $liderHaLiderado = null;
}

if (count($tiposFormacion) === 0) {
    responderJson(
        true,
        'Seleccione al menos una opción de formación.',
        array(),
        400
    );
}

/*
 * Cargar conexiones multibase.
 */
require_once('../CONFIG/sys.roles.php');
require_once('../CONFIG/sys.brigadistas.php');
require_once('../CONFIG/sys.brigadistas.archivos.php');

if (
    !isset($conRoles) ||
    !($conRoles instanceof mysqli) ||
    !isset($conBrigadistas) ||
    !($conBrigadistas instanceof mysqli)
) {
    cerrarConexiones(
        $conRoles ?? null,
        $conBrigadistas ?? null
    );

    responderJson(
        true,
        'No fue posible establecer las conexiones.',
        array(),
        500
    );
}

if (
    !isset($rutaFirmasRoles) ||
    !is_string($rutaFirmasRoles) ||
    trim($rutaFirmasRoles) === '' ||
    !isset($rutaArchivosBrigadistas) ||
    !is_string($rutaArchivosBrigadistas) ||
    trim($rutaArchivosBrigadistas) === ''
) {
    cerrarConexiones(
        $conRoles,
        $conBrigadistas
    );

    responderJson(
        true,
        'No se encuentra configurado el almacenamiento de firmas.',
        array(),
        500
    );
}

mysqli_set_charset($conRoles, 'utf8mb4');
mysqli_set_charset(
    $conBrigadistas,
    'utf8mb4'
);

/*
 * Volver a consultar los datos históricos en Roles.
 *
 * No se confía en nombres, cargo o teléfono
 * enviados desde el navegador.
 */
$sqlPersona = "
    SELECT
        p.PK_persona,
        p.ci_p,
        p.nom_p,
        p.ap_p,
        p.telf_p,
        p.firm_p,
        c.cargo_cg
    FROM persona AS p
    INNER JOIN cargo AS c
        ON c.PK_cg = p.FK_cg
    WHERE p.ci_p = ?
    LIMIT 1
";

$stmtPersona = mysqli_prepare(
    $conRoles,
    $sqlPersona
);

if (!$stmtPersona) {
    error_log(
        'No fue posible preparar la consulta de Roles: ' .
            mysqli_error($conRoles)
    );

    cerrarConexiones(
        $conRoles,
        $conBrigadistas
    );

    responderJson(
        true,
        'No fue posible verificar al colaborador.',
        array(),
        500
    );
}

mysqli_stmt_bind_param(
    $stmtPersona,
    's',
    $identificacion
);

mysqli_stmt_execute($stmtPersona);

$resultadoPersona = mysqli_stmt_get_result(
    $stmtPersona
);

$persona = mysqli_fetch_assoc(
    $resultadoPersona
);

mysqli_stmt_close($stmtPersona);

if (!$persona) {
    cerrarConexiones(
        $conRoles,
        $conBrigadistas
    );

    responderJson(
        true,
        'El colaborador no existe en la base de Roles.',
        array(),
        404
    );
}

$nombresCompletos = trim(
    $persona['nom_p'] . ' ' .
        $persona['ap_p']
);

$cargoActual = trim(
    (string) $persona['cargo_cg']
);

$referenciaFirma = trim(
    (string) (
        $persona['firm_p'] ?? ''
    )
);

/*
 * Validar datos laborales mínimos.
 */
if (
    $nombresCompletos === '' ||
    $cargoActual === ''
) {
    cerrarConexiones(
        $conRoles,
        $conBrigadistas
    );

    responderJson(
        true,
        'Los datos laborales del colaborador están incompletos.',
        array(),
        409
    );
}

/*
 * Consultar en Roles al responsable autenticado.
 *
 * La identificación se obtiene exclusivamente
 * desde la sesión de KLUSSA.
 */
$sqlResponsableHse = "
    SELECT
        p.PK_persona,
        p.ci_p,
        p.nom_p,
        p.ap_p,
        p.firm_p,
        p.status_p
    FROM persona AS p
    WHERE p.ci_p = ?
    LIMIT 1
";

$stmtResponsableHse = mysqli_prepare(
    $conRoles,
    $sqlResponsableHse
);

if (!$stmtResponsableHse) {
    error_log(
        'No fue posible preparar la consulta del responsable HSE: ' .
            mysqli_error($conRoles)
    );

    cerrarConexiones(
        $conRoles,
        $conBrigadistas
    );

    responderJson(
        true,
        'No fue posible verificar al responsable HSE.',
        array(),
        500
    );
}

mysqli_stmt_bind_param(
    $stmtResponsableHse,
    's',
    $identificacionSesion
);

if (!mysqli_stmt_execute($stmtResponsableHse)) {
    error_log(
        'No fue posible consultar al responsable HSE: ' .
            mysqli_stmt_error($stmtResponsableHse)
    );

    mysqli_stmt_close(
        $stmtResponsableHse
    );

    cerrarConexiones(
        $conRoles,
        $conBrigadistas
    );

    responderJson(
        true,
        'No fue posible verificar al responsable HSE.',
        array(),
        500
    );
}

$resultadoResponsableHse =
    mysqli_stmt_get_result(
        $stmtResponsableHse
    );

$personaHse = mysqli_fetch_assoc(
    $resultadoResponsableHse
);

mysqli_stmt_close(
    $stmtResponsableHse
);

if (!$personaHse) {
    cerrarConexiones(
        $conRoles,
        $conBrigadistas
    );

    responderJson(
        true,
        'El responsable autenticado no existe en Roles.',
        array(),
        404
    );
}

$referenciaPersonaHse = trim(
    (string) $personaHse['PK_persona']
);

$responsableHse = trim(
    (string) $personaHse['nom_p'] .
        ' ' .
        (string) $personaHse['ap_p']
);

$referenciaFirmaHse = trim(
    (string) (
        $personaHse['firm_p'] ?? ''
    )
);

$estadoResponsableRoles = (int) (
    $personaHse['status_p'] ?? 0
);

if (
    $referenciaPersonaHse === '' ||
    $responsableHse === ''
) {
    cerrarConexiones(
        $conRoles,
        $conBrigadistas
    );

    responderJson(
        true,
        'Los datos del responsable HSE están incompletos en Roles.',
        array(),
        409
    );
}

/*
 * Aprobado y No aprobado requieren una firma HSE.
 *
 * Pendiente puede guardarse sin copia de firma HSE.
 */
if (
    (
        $idEstadoParticipacion === 1 ||
        $idEstadoParticipacion === 2
    ) &&
    (
        $referenciaFirmaHse === '' ||
        strcasecmp(
            $referenciaFirmaHse,
            'N/A'
        ) === 0 ||
        preg_match(
            '/\.png$/i',
            $referenciaFirmaHse
        ) !== 1
    )
) {
    cerrarConexiones(
        $conRoles,
        $conBrigadistas
    );

    responderJson(
        true,
        'La firma del responsable es obligatoria para aprobar o marcar como no aprobado.',
        array(),
        409
    );
}


/*
 * Variables utilizadas para limpiar la copia
 * histórica si la transacción se revierte.
 */
$rutaFisicaFirmaCopiada = null;
$directorioVersionCreado = null;

$rutaFisicaFirmaHseCopiada = null;
$directorioVersionHseCreado = null;


/*
 * Iniciar transacción únicamente en Brigadistas.
 */
mysqli_begin_transaction(
    $conBrigadistas
);

try {
    /*
     * Bloquear y comprobar si existe una versión actual.
     */
    $sqlActual = "
        SELECT
            PK_brigadista
        FROM hse_brigadista
        WHERE persona_version_actual = ?
        LIMIT 1
        FOR UPDATE
    ";

    $stmtActual = mysqli_prepare(
        $conBrigadistas,
        $sqlActual
    );

    if (!$stmtActual) {
        throw new RuntimeException(
            'No fue posible preparar la comprobación del expediente.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtActual,
        's',
        $identificacion
    );

    mysqli_stmt_execute($stmtActual);

    $resultadoActual =
        mysqli_stmt_get_result($stmtActual);

    $expedienteActual =
        mysqli_fetch_assoc($resultadoActual);

    mysqli_stmt_close($stmtActual);

    if ($expedienteActual) {
        throw new DomainException(
            'El colaborador ya tiene un expediente actual.'
        );
    }

    /*
     * Obtener el área y validar que exista.
     */
    $sqlArea = "
        SELECT
            nombre_area
        FROM cat_area_trabajo
        WHERE PK_area_trabajo = ?
          AND estado = 1
        LIMIT 1
    ";

    $stmtArea = mysqli_prepare(
        $conBrigadistas,
        $sqlArea
    );

    if (!$stmtArea) {
        throw new RuntimeException(
            'No fue posible validar el área.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtArea,
        'i',
        $idAreaTrabajo
    );

    mysqli_stmt_execute($stmtArea);

    $resultadoArea =
        mysqli_stmt_get_result($stmtArea);

    $area = mysqli_fetch_assoc(
        $resultadoArea
    );

    mysqli_stmt_close($stmtArea);

    if (!$area) {
        throw new DomainException(
            'El área seleccionada no es válida.'
        );
    }

    $nombreArea = $area['nombre_area'];

    /*
     * Validar grupo sanguíneo.
     */
    $sqlGrupo = "
        SELECT PK_grupo_sang
        FROM cat_grupo_sanguineo
        WHERE PK_grupo_sang = ?
        LIMIT 1
    ";

    $stmtGrupo = mysqli_prepare(
        $conBrigadistas,
        $sqlGrupo
    );

    if (!$stmtGrupo) {
        throw new RuntimeException(
            'No fue posible validar el grupo sanguíneo.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtGrupo,
        'i',
        $idGrupoSanguineo
    );

    mysqli_stmt_execute($stmtGrupo);

    $resultadoGrupo =
        mysqli_stmt_get_result($stmtGrupo);

    $grupo = mysqli_fetch_assoc(
        $resultadoGrupo
    );

    mysqli_stmt_close($stmtGrupo);

    if (!$grupo) {
        throw new DomainException(
            'El grupo sanguíneo seleccionado no es válido.'
        );
    }

    /*
     * Validar rol de brigada.
     */
    $sqlRol = "
        SELECT PK_rol_brigada
        FROM cat_rol_brigada
        WHERE PK_rol_brigada = ?
        LIMIT 1
    ";

    $stmtRol = mysqli_prepare(
        $conBrigadistas,
        $sqlRol
    );

    if (!$stmtRol) {
        throw new RuntimeException(
            'No fue posible validar el rol.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtRol,
        'i',
        $idRolBrigada
    );

    mysqli_stmt_execute($stmtRol);

    $resultadoRol =
        mysqli_stmt_get_result($stmtRol);

    $rolBrigada = mysqli_fetch_assoc(
        $resultadoRol
    );

    mysqli_stmt_close($stmtRol);

    if (!$rolBrigada) {
        throw new DomainException(
            'El rol seleccionado no es válido.'
        );
    }

    /*
     * Validar áreas de experiencia.
     */
    if ($tieneExperiencia === 1) {
        $idsValidosExperiencia = array();

        $resultadoCatalogoExperiencia =
            mysqli_query(
                $conBrigadistas,
                "
                    SELECT PK_area_exp
                    FROM cat_area_experiencia
                "
            );

        if (!$resultadoCatalogoExperiencia) {
            throw new RuntimeException(
                'No fue posible validar la experiencia.'
            );
        }

        while (
            $fila = mysqli_fetch_assoc(
                $resultadoCatalogoExperiencia
            )
        ) {
            $idsValidosExperiencia[] =
                (int) $fila['PK_area_exp'];
        }

        mysqli_free_result(
            $resultadoCatalogoExperiencia
        );

        foreach (
            $areasExperiencia as $idAreaExperiencia
        ) {
            if (
                !in_array(
                    $idAreaExperiencia,
                    $idsValidosExperiencia,
                    true
                )
            ) {
                throw new DomainException(
                    'Una de las áreas de experiencia no es válida.'
                );
            }
        }

        $seleccionoOtraExperiencia =
            in_array(11, $areasExperiencia, true);

        if (
            $seleccionoOtraExperiencia &&
            (
                $expAreasOtra === null ||
                $expAreasOtra === ''
            )
        ) {
            throw new DomainException(
                'Especifique la otra área de experiencia.'
            );
        }

        if (!$seleccionoOtraExperiencia) {
            $expAreasOtra = null;
        }
    }

    /*
     * Validar tipos de formación.
     */
    $idsValidosFormacion = array();

    $resultadoCatalogoFormacion =
        mysqli_query(
            $conBrigadistas,
            "
                SELECT PK_tipo_form
                FROM cat_tipo_formacion
            "
        );

    if (!$resultadoCatalogoFormacion) {
        throw new RuntimeException(
            'No fue posible validar la formación.'
        );
    }

    while (
        $fila = mysqli_fetch_assoc(
            $resultadoCatalogoFormacion
        )
    ) {
        $idsValidosFormacion[] =
            (int) $fila['PK_tipo_form'];
    }

    mysqli_free_result(
        $resultadoCatalogoFormacion
    );

    foreach (
        $tiposFormacion as $idFormacion
    ) {
        if (
            !in_array(
                $idFormacion,
                $idsValidosFormacion,
                true
            )
        ) {
            throw new DomainException(
                'Una de las formaciones no es válida.'
            );
        }
    }

    /*
     * Ninguna, ID 12, es excluyente.
     */
    if (
        in_array(12, $tiposFormacion, true) &&
        count($tiposFormacion) > 1
    ) {
        throw new DomainException(
            'La opción Ninguna no puede combinarse con otras formaciones.'
        );
    }

    $seleccionoOtraFormacion =
        in_array(13, $tiposFormacion, true);

    if (
        $seleccionoOtraFormacion &&
        (
            $formRecibidaOtra === null ||
            $formRecibidaOtra === ''
        )
    ) {
        throw new DomainException(
            'Especifique la otra formación recibida.'
        );
    }

    if (!$seleccionoOtraFormacion) {
        $formRecibidaOtra = null;
    }

    // Pendiente conserva el expediente como BORRADOR.
    // Aprobado o No aprobado cierran el expediente.

    $nombreEstadoExpediente =
        $idEstadoParticipacion === 3
        ? 'BORRADOR'
        : 'CERRADO';

    $sqlEstadoExpediente = "
    SELECT
        PK_estado_expediente
    FROM cat_estado_expediente
    WHERE nombre_estado = ?
    LIMIT 1
";

    $stmtEstadoExpediente = mysqli_prepare(
        $conBrigadistas,
        $sqlEstadoExpediente
    );

    if (!$stmtEstadoExpediente) {
        throw new RuntimeException(
            'No fue posible preparar el estado del expediente.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtEstadoExpediente,
        's',
        $nombreEstadoExpediente
    );

    if (!mysqli_stmt_execute($stmtEstadoExpediente)) {
        mysqli_stmt_close(
            $stmtEstadoExpediente
        );

        throw new RuntimeException(
            'No fue posible consultar el estado del expediente.'
        );
    }

    $resultadoEstadoExpediente =
        mysqli_stmt_get_result(
            $stmtEstadoExpediente
        );

    $estadoExpediente = mysqli_fetch_assoc(
        $resultadoEstadoExpediente
    );

    mysqli_stmt_close(
        $stmtEstadoExpediente
    );

    if (!$estadoExpediente) {
        throw new RuntimeException(
            'No se encontró el estado requerido del expediente.'
        );
    }

    $idEstadoExpediente = (int) (
        $estadoExpediente['PK_estado_expediente']
    );

    /*
 * Copiar la firma histórica del trabajador cuando
 * Roles tenga una referencia válida.
 *
 * Si firm_p está vacío o contiene N/A, el expediente
 * puede permanecer como BORRADOR sin firma.
 */
    $firmaTrabajador = null;

    if (
        $referenciaFirma !== '' &&
        strcasecmp($referenciaFirma, 'N/A') !== 0
    ) {
        $firmaTrabajador = copiarFirmaHistorica(
            $referenciaFirma,
            $identificacion,
            0,
            $rutaFirmasRoles,
            $rutaArchivosBrigadistas,
            $rutaFisicaFirmaCopiada,
            $directorioVersionCreado
        );
    }

    // Pendiente puede conservarse sin firma HSE.
    // Aprobado y No aprobado requieren una copia histórica.

    $firmaHse = null;

    if (
        $idEstadoParticipacion === 1 ||
        $idEstadoParticipacion === 2
    ) {
        $firmaHse = copiarFirmaHistorica(
            $referenciaFirmaHse,
            $identificacion,
            0,
            $rutaFirmasRoles,
            $rutaArchivosBrigadistas,
            $rutaFisicaFirmaHseCopiada,
            $directorioVersionHseCreado,
            'firma_hse.png'
        );
    }

    /*
     * Insertar expediente principal.
     */
    $sqlInsertarBrigadista = "
        INSERT INTO hse_brigadista (
            FK_persona,
            numero_version,
            FK_estado_expediente,
            es_version_actual,
            FK_brigadista_anterior,
            nombres_completos,
            identificacion,
            FK_area_trabajo,
            area_trabajo,
            cargo_actual,
            fecha_ingreso_brigada,
            antiguedad_empresa,
            telefono_contacto,
            FK_grupo_sanguineo,
            tiene_experiencia,
            exp_organizacion,
            exp_areas_otra,
            FK_rol_brigada,
            lider_ha_liderado,
            form_recibida_otra,
            acepta_proteccion_datos,
            fc_aceptacion_datos,
            acepta_declaracion,
            fc_aceptacion_declaracion,
            firma_trabajador,
            usuario_creacion
        ) VALUES (
            ?,
            0,
            ?,
            1,
            NULL,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            1,
            NOW(),
            1,
            NOW(),
            ?,
            ?
        )
    ";

    $stmtBrigadista = mysqli_prepare(
        $conBrigadistas,
        $sqlInsertarBrigadista
    );

    if (!$stmtBrigadista) {
        throw new RuntimeException(
            'No fue posible preparar el expediente.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtBrigadista,
        'sississsssiissiisss',
        $referenciaPersona,
        $idEstadoExpediente,
        $nombresCompletos,
        $identificacion,
        $idAreaTrabajo,
        $nombreArea,
        $cargoActual,
        $fechaIngresoBrigada,
        $antiguedadEmpresa,
        $telefonoContacto,
        $idGrupoSanguineo,
        $tieneExperiencia,
        $expOrganizacion,
        $expAreasOtra,
        $idRolBrigada,
        $liderHaLiderado,
        $formRecibidaOtra,
        $firmaTrabajador,
        $usuarioSesion
    );

    if (!mysqli_stmt_execute($stmtBrigadista)) {
        throw new RuntimeException(
            'No fue posible crear el expediente.'
        );
    }

    $idBrigadista = (int) mysqli_insert_id(
        $conBrigadistas
    );

    mysqli_stmt_close($stmtBrigadista);

    /*
     * Insertar contacto de emergencia.
     */
    $sqlContacto = "
        INSERT INTO hse_contacto_emergencia (
            FK_brigadista,
            nombre_contacto,
            parentesco,
            telefono_emergencia
        ) VALUES (?, ?, ?, ?)
    ";

    $stmtContacto = mysqli_prepare(
        $conBrigadistas,
        $sqlContacto
    );

    if (!$stmtContacto) {
        throw new RuntimeException(
            'No fue posible preparar el contacto.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtContacto,
        'isss',
        $idBrigadista,
        $nombreContacto,
        $parentesco,
        $telefonoEmergencia
    );

    if (!mysqli_stmt_execute($stmtContacto)) {
        throw new RuntimeException(
            'No fue posible guardar el contacto.'
        );
    }

    mysqli_stmt_close($stmtContacto);

    /*
     * Insertar áreas de experiencia.
     */
    if ($tieneExperiencia === 1) {
        $sqlExperiencia = "
            INSERT INTO hse_brigadista_experiencia (
                FK_brigadista,
                FK_area_exp
            ) VALUES (?, ?)
        ";

        $stmtExperiencia = mysqli_prepare(
            $conBrigadistas,
            $sqlExperiencia
        );

        if (!$stmtExperiencia) {
            throw new RuntimeException(
                'No fue posible preparar la experiencia.'
            );
        }

        foreach (
            $areasExperiencia as $idAreaExperiencia
        ) {
            mysqli_stmt_bind_param(
                $stmtExperiencia,
                'ii',
                $idBrigadista,
                $idAreaExperiencia
            );

            if (
                !mysqli_stmt_execute(
                    $stmtExperiencia
                )
            ) {
                throw new RuntimeException(
                    'No fue posible guardar la experiencia.'
                );
            }
        }

        mysqli_stmt_close(
            $stmtExperiencia
        );
    }

    /*
     * Insertar formación.
     */
    $sqlFormacion = "
        INSERT INTO hse_brigadista_formacion (
            FK_brigadista,
            FK_tipo_form
        ) VALUES (?, ?)
    ";

    $stmtFormacion = mysqli_prepare(
        $conBrigadistas,
        $sqlFormacion
    );

    if (!$stmtFormacion) {
        throw new RuntimeException(
            'No fue posible preparar la formación.'
        );
    }

    foreach (
        $tiposFormacion as $idFormacion
    ) {
        mysqli_stmt_bind_param(
            $stmtFormacion,
            'ii',
            $idBrigadista,
            $idFormacion
        );

        if (
            !mysqli_stmt_execute(
                $stmtFormacion
            )
        ) {
            throw new RuntimeException(
                'No fue posible guardar la formación.'
            );
        }
    }

    mysqli_stmt_close($stmtFormacion);

    // Registrar la decisión HSE.
    //
    // Pendiente puede guardar firma_hse como NULL.
    // Aprobado y No aprobado ya tienen una copia
    // histórica en firma_hse.png.

    $sqlValidacionHse = "
    INSERT INTO hse_validacion_hse (
        FK_brigadista,
        FK_estado_participacion,
        FK_persona_hse,
        responsable_hse,
        firma_hse,
        observacion_hse
    ) VALUES (
        ?,
        ?,
        ?,
        ?,
        ?,
        ?
    )
";

    $stmtValidacionHse = mysqli_prepare(
        $conBrigadistas,
        $sqlValidacionHse
    );

    if (!$stmtValidacionHse) {
        throw new RuntimeException(
            'No fue posible preparar la validación HSE.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtValidacionHse,
        'iissss',
        $idBrigadista,
        $idEstadoParticipacion,
        $referenciaPersonaHse,
        $responsableHse,
        $firmaHse,
        $observacionHse
    );

    if (!mysqli_stmt_execute($stmtValidacionHse)) {
        mysqli_stmt_close(
            $stmtValidacionHse
        );

        throw new RuntimeException(
            'No fue posible registrar la validación HSE.'
        );
    }

    mysqli_stmt_close(
        $stmtValidacionHse
    );

    /*
     * Obtener acción CREACION.
     */
    $resultadoAccion = mysqli_query(
        $conBrigadistas,
        "
            SELECT PK_accion_auditoria
            FROM cat_accion_auditoria
            WHERE codigo_accion = 'CREACION'
            LIMIT 1
        "
    );

    $accionCreacion = mysqli_fetch_assoc(
        $resultadoAccion
    );

    mysqli_free_result(
        $resultadoAccion
    );

    if (!$accionCreacion) {
        throw new RuntimeException(
            'No se encontró la acción de auditoría.'
        );
    }

    $idAccionCreacion = (int) (
        $accionCreacion['PK_accion_auditoria']
    );

    $codigoEvento = generarUuidV4();

    $detalleAuditoria =

        'Creación de la versión 0 del expediente.';

    /*
     * Insertar auditoría.
     */
    $sqlAuditoria = "
        INSERT INTO hse_auditoria_brigadista (
            FK_brigadista,
            FK_accion_auditoria,
            codigo_evento,
            campo_modificado,
            valor_anterior,
            valor_nuevo,
            usuario_accion,
            detalle
        ) VALUES (
            ?,
            ?,
            ?,
            NULL,
            NULL,
            NULL,
            ?,
            ?
        )
    ";

    $stmtAuditoria = mysqli_prepare(
        $conBrigadistas,
        $sqlAuditoria
    );

    if (!$stmtAuditoria) {
        throw new RuntimeException(
            'No fue posible preparar la auditoría.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtAuditoria,
        'iisss',
        $idBrigadista,
        $idAccionCreacion,
        $codigoEvento,
        $usuarioSesion,
        $detalleAuditoria
    );

    if (!mysqli_stmt_execute($stmtAuditoria)) {
        throw new RuntimeException(
            'No fue posible registrar la auditoría.'
        );
    }

    mysqli_stmt_close($stmtAuditoria);

    // Aprobado y No aprobado generan una segunda auditoría.
    // Pendiente conserva únicamente la auditoría CREACION.

    if (
        $idEstadoParticipacion === 1 ||
        $idEstadoParticipacion === 2
    ) {
        $codigoAccionDecision =
            $idEstadoParticipacion === 1
            ? 'APROBACION'
            : 'NO_APROBACION';

        $detalleDecision =
            $idEstadoParticipacion === 1
            ? 'Aprobación del brigadista y cierre del expediente.'
            : 'No aprobación del brigadista y cierre del expediente.';

        $sqlAccionDecision = "
        SELECT
            PK_accion_auditoria
        FROM cat_accion_auditoria
        WHERE codigo_accion = ?
        LIMIT 1
    ";

        $stmtAccionDecision = mysqli_prepare(
            $conBrigadistas,
            $sqlAccionDecision
        );

        if (!$stmtAccionDecision) {
            throw new RuntimeException(
                'No fue posible preparar la acción de la decisión HSE.'
            );
        }

        mysqli_stmt_bind_param(
            $stmtAccionDecision,
            's',
            $codigoAccionDecision
        );

        if (!mysqli_stmt_execute($stmtAccionDecision)) {
            mysqli_stmt_close(
                $stmtAccionDecision
            );

            throw new RuntimeException(
                'No fue posible consultar la acción de la decisión HSE.'
            );
        }

        $resultadoAccionDecision =
            mysqli_stmt_get_result(
                $stmtAccionDecision
            );

        $accionDecision = mysqli_fetch_assoc(
            $resultadoAccionDecision
        );

        mysqli_stmt_close(
            $stmtAccionDecision
        );

        if (!$accionDecision) {
            throw new RuntimeException(
                'No se encontró la acción de auditoría para la decisión HSE.'
            );
        }

        $idAccionDecision = (int) (
            $accionDecision['PK_accion_auditoria']
        );

        $sqlAuditoriaDecision = "
        INSERT INTO hse_auditoria_brigadista (
            FK_brigadista,
            FK_accion_auditoria,
            codigo_evento,
            campo_modificado,
            valor_anterior,
            valor_nuevo,
            usuario_accion,
            detalle
        ) VALUES (
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?
        )
    ";

        $stmtAuditoriaDecision = mysqli_prepare(
            $conBrigadistas,
            $sqlAuditoriaDecision
        );

        if (!$stmtAuditoriaDecision) {
            throw new RuntimeException(
                'No fue posible preparar la auditoría de la decisión HSE.'
            );
        }

        $campoDecision =
            'FK_estado_participacion';

        $valorAnteriorDecision =
            'Pendiente';

        $valorNuevoDecision =
            $idEstadoParticipacion === 1
            ? 'Aprobado'
            : 'No aprobado';

        mysqli_stmt_bind_param(
            $stmtAuditoriaDecision,
            'iissssss',
            $idBrigadista,
            $idAccionDecision,
            $codigoEvento,
            $campoDecision,
            $valorAnteriorDecision,
            $valorNuevoDecision,
            $usuarioSesion,
            $detalleDecision
        );

        if (!mysqli_stmt_execute($stmtAuditoriaDecision)) {
            mysqli_stmt_close(
                $stmtAuditoriaDecision
            );

            throw new RuntimeException(
                'No fue posible registrar la auditoría de la decisión HSE.'
            );
        }

        mysqli_stmt_close(
            $stmtAuditoriaDecision
        );
    }

    /*
     * Crear el estado operativo inicial.
     *
     * Solo se crea cuando el expediente queda Aprobado
     * y la persona nunca ha tenido historial operativo.
     *
     * Si ya existe cualquier historial ACTIVO/PASIVO,
     * se conserva el estado operativo existente.
     */
    $estadoOperativoInicialCreado = false;

    if ($idEstadoParticipacion === 1) {
        $sqlEstadoOperativoInicial = "
            INSERT INTO hse_estado_operativo_brigadista (
                FK_persona,
                FK_estado_operativo,
                FK_brigadista_referencia,
                motivo,
                usuario_accion,
                es_actual
            )
            SELECT
                ?,
                eo.PK_estado_operativo,
                ?,
                'Activación inicial por aprobación del expediente.',
                ?,
                1
            FROM cat_estado_operativo_brigadista AS eo
            WHERE eo.codigo_estado = 'ACTIVO'
              AND eo.estado = 1
              AND NOT EXISTS (
                  SELECT 1
                  FROM hse_estado_operativo_brigadista AS ho
                  WHERE ho.FK_persona = ?
              )
            LIMIT 1
        ";

        $stmtEstadoOperativoInicial = mysqli_prepare(
            $conBrigadistas,
            $sqlEstadoOperativoInicial
        );

        if (!$stmtEstadoOperativoInicial) {
            throw new RuntimeException(
                'No fue posible preparar el estado operativo inicial.'
            );
        }

        mysqli_stmt_bind_param(
            $stmtEstadoOperativoInicial,
            'siss',
            $referenciaPersona,
            $idBrigadista,
            $usuarioSesion,
            $referenciaPersona
        );

        if (
            !mysqli_stmt_execute(
                $stmtEstadoOperativoInicial
            )
        ) {
            mysqli_stmt_close(
                $stmtEstadoOperativoInicial
            );

            throw new RuntimeException(
                'No fue posible crear el estado operativo inicial.'
            );
        }

        $filasEstadoOperativo = mysqli_stmt_affected_rows(
            $stmtEstadoOperativoInicial
        );

        mysqli_stmt_close(
            $stmtEstadoOperativoInicial
        );

        if (
            $filasEstadoOperativo !== 0 &&
            $filasEstadoOperativo !== 1
        ) {
            throw new RuntimeException(
                'El resultado del estado operativo inicial no es válido.'
            );
        }

        $estadoOperativoInicialCreado = (
            $filasEstadoOperativo === 1
        );
    }

    /*
 * En modo de prueba se ejecutan todas las operaciones,
 * pero se revierten para no conservar registros.
 */
    if ($modoPrueba) {
        mysqli_rollback($conBrigadistas);

        eliminarArchivoTemporal(
            $rutaFisicaFirmaCopiada
        );

        eliminarDirectoriosVacios(
            $directorioVersionCreado,
            $rutaArchivosBrigadistas
        );

        eliminarArchivoTemporal(
            $rutaFisicaFirmaHseCopiada
        );

        eliminarDirectoriosVacios(
            $directorioVersionHseCreado,
            $rutaArchivosBrigadistas
        );

        cerrarConexiones(
            $conRoles,
            $conBrigadistas
        );

        responderJson(
            false,
            'La prueba transaccional terminó correctamente. No se guardaron registros.',
            array(
                'modo_prueba' =>
                true,
                'numero_version' =>
                0,
                'estado' =>
                $nombreEstadoExpediente,
                'estado_participacion' =>
                $idEstadoParticipacion,
                'validacion_hse_insertada' =>
                true,
                'estado_operativo_inicial_creado' =>
                $estadoOperativoInicialCreado
            ),
            200
        );
    }

    /*
 * Confirmar toda la operación real.
 */
    $mensajeOperacion = '';

    if ($idEstadoParticipacion === 1) {
        $mensajeOperacion =
            'El expediente fue aprobado y cerrado.';
    } elseif ($idEstadoParticipacion === 2) {
        $mensajeOperacion =
            'El expediente fue marcado como no aprobado y cerrado.';
    } else {
        $mensajeOperacion =
            'El expediente fue guardado como borrador pendiente.';
    }

    mysqli_commit($conBrigadistas);

    cerrarConexiones(
        $conRoles,
        $conBrigadistas
    );

    responderJson(
        false,
        $mensajeOperacion,
        array(
            'id_brigadista' =>
            $idBrigadista,
            'numero_version' =>
            0,
            'estado' =>
            $nombreEstadoExpediente,
            'estado_participacion' =>
            $idEstadoParticipacion,
            'estado_operativo_inicial_creado' =>
            $estadoOperativoInicialCreado,
            'codigo_evento' =>
            $codigoEvento
        ),
        201
    );
} catch (DomainException $e) {
    mysqli_rollback($conBrigadistas);

    eliminarArchivoTemporal(
        $rutaFisicaFirmaHseCopiada
    );

    eliminarDirectoriosVacios(
        $directorioVersionHseCreado,
        $rutaArchivosBrigadistas
    );

    eliminarArchivoTemporal(
        $rutaFisicaFirmaCopiada
    );

    eliminarDirectoriosVacios(
        $directorioVersionCreado,
        $rutaArchivosBrigadistas
    );

    cerrarConexiones(
        $conRoles,
        $conBrigadistas
    );

    responderJson(
        true,
        $e->getMessage(),
        array(),
        409
    );
} catch (Throwable $e) {
    mysqli_rollback($conBrigadistas);

    eliminarArchivoTemporal(
        $rutaFisicaFirmaHseCopiada
    );

    eliminarDirectoriosVacios(
        $directorioVersionHseCreado,
        $rutaArchivosBrigadistas
    );

    eliminarArchivoTemporal(
        $rutaFisicaFirmaCopiada
    );

    eliminarDirectoriosVacios(
        $directorioVersionCreado,
        $rutaArchivosBrigadistas
    );

    error_log(
        'Error al guardar expediente de Brigadistas: ' .
            $e->getMessage()
    );

    cerrarConexiones(
        $conRoles,
        $conBrigadistas
    );

    responderJson(
        true,
        'No fue posible guardar el expediente.',
        array(),
        500
    );
}
