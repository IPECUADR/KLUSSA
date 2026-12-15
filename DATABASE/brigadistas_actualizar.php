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


    $rutaDestinoFirma =
        $directorioVersionCreado .
        DIRECTORY_SEPARATOR .
        $nombreDestino;

    if (file_exists($rutaDestinoFirma)) {
        throw new RuntimeException(
            'Ya existe una firma histórica para esta versión.'
        );
    }

    $rutaFisicaCopiada = $rutaDestinoFirma;

    if (
        !copy(
            $rutaOrigenReal,
            $rutaFisicaCopiada
        )
    ) {
        throw new RuntimeException(
            'No fue posible copiar la firma histórica.'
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
 * Este servicio funciona únicamente para editar
 * un expediente existente.
 */
$modoFormulario = strtoupper(
    trim(
        (string) (
            $datos['modo'] ?? ''
        )
    )
);

$idBrigadistaEditar = filter_var(
    $datos['id_brigadista'] ?? null,
    FILTER_VALIDATE_INT
);

$numeroVersionEditar = filter_var(
    $datos['numero_version'] ?? null,
    FILTER_VALIDATE_INT
);

if ($modoFormulario !== 'EDITAR') {
    responderJson(
        true,
        'El servicio solicitado solo permite editar expedientes existentes.',
        array(),
        400
    );
}

if (
    $idBrigadistaEditar === false ||
    $idBrigadistaEditar === null ||
    $idBrigadistaEditar <= 0
) {
    responderJson(
        true,
        'El identificador del expediente no es válido.',
        array(),
        400
    );
}

if (
    $numeroVersionEditar === false ||
    $numeroVersionEditar === null ||
    $numeroVersionEditar < 0
) {
    responderJson(
        true,
        'El número de versión del expediente no es válido.',
        array(),
        400
    );
}

/*
 * Modo de prueba transaccional para la edición.
 *
 * Si recibe modo_prueba = 1, ejecutará todas las
 * validaciones y actualizaciones, pero finalizará
 * con ROLLBACK.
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
    // Bloquear el expediente que se desea editar.

    $sqlExpedienteEditar = "
    SELECT
        b.PK_brigadista,
        b.FK_persona,
        b.numero_version,
        b.FK_estado_expediente,
        b.es_version_actual,
        b.identificacion,
        b.firma_trabajador,
        ee.nombre_estado AS estado_expediente,
        v.FK_estado_participacion,
        v.firma_hse,
        v.observacion_hse
    FROM hse_brigadista AS b
    INNER JOIN cat_estado_expediente AS ee
        ON ee.PK_estado_expediente =
            b.FK_estado_expediente
    LEFT JOIN hse_validacion_hse AS v
        ON v.FK_brigadista =
            b.PK_brigadista
    WHERE b.PK_brigadista = ?
    LIMIT 1
    FOR UPDATE
";

    $stmtExpedienteEditar = mysqli_prepare(
        $conBrigadistas,
        $sqlExpedienteEditar
    );

    if (!$stmtExpedienteEditar) {
        throw new RuntimeException(
            'No fue posible preparar la consulta del expediente.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtExpedienteEditar,
        'i',
        $idBrigadistaEditar
    );

    if (!mysqli_stmt_execute($stmtExpedienteEditar)) {
        mysqli_stmt_close(
            $stmtExpedienteEditar
        );

        throw new RuntimeException(
            'No fue posible bloquear el expediente.'
        );
    }

    $resultadoExpedienteEditar =
        mysqli_stmt_get_result(
            $stmtExpedienteEditar
        );

    $expedienteEditar = mysqli_fetch_assoc(
        $resultadoExpedienteEditar
    );

    mysqli_stmt_close(
        $stmtExpedienteEditar
    );

    if (!$expedienteEditar) {
        throw new DomainException(
            'El expediente solicitado no existe.'
        );
    }

    if (
        (int) $expedienteEditar['numero_version'] !==
        (int) $numeroVersionEditar
    ) {
        throw new DomainException(
            'La versión del expediente no coincide con la versión solicitada.'
        );
    }

    if (
        (int) $expedienteEditar['es_version_actual'] !== 1
    ) {
        throw new DomainException(
            'El expediente ya no corresponde a la versión actual.'
        );
    }

    $estadoExpedienteActual = strtoupper(
        trim(
            (string) $expedienteEditar['estado_expediente']
        )
    );

    if ($estadoExpedienteActual !== 'BORRADOR') {
        throw new DomainException(
            'Solo se pueden editar expedientes en estado BORRADOR.'
        );
    }

    if (
        trim(
            (string) $expedienteEditar['identificacion']
        ) !== $identificacion
    ) {
        throw new DomainException(
            'La identificación no coincide con el expediente almacenado.'
        );
    }

    if (
        trim(
            (string) $expedienteEditar['FK_persona']
        ) !== $referenciaPersona
    ) {
        throw new DomainException(
            'La referencia de la persona no coincide con el expediente.'
        );
    }

    $idBrigadista = (int) (
        $expedienteEditar['PK_brigadista']
    );

    $estadoParticipacionAnterior = (
        $expedienteEditar['FK_estado_participacion']
        !== null
    )
        ? (int) $expedienteEditar['FK_estado_participacion']
        : 3;

    $firmaTrabajadorActual = (
        $expedienteEditar['firma_trabajador']
        !== null
    )
        ? trim(
            (string) $expedienteEditar['firma_trabajador']
        )
        : null;

    $firmaHseActual = (
        $expedienteEditar['firma_hse']
        !== null
    )
        ? trim(
            (string) $expedienteEditar['firma_hse']
        )
        : null;

    $observacionHseAnterior = (
        $expedienteEditar['observacion_hse']
        !== null
    )
        ? trim(
            (string) $expedienteEditar['observacion_hse']
        )
        : null;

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

    // En edición se conserva la firma histórica existente.
    // No se vuelve a copiar la firma del trabajador.

    $firmaTrabajador = $firmaTrabajadorActual;

    if (
        $firmaTrabajador === null ||
        $firmaTrabajador === ''
    ) {
        throw new DomainException(
            'El expediente no tiene una firma histórica del trabajador.'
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
            (int) $numeroVersionEditar,
            $rutaFirmasRoles,
            $rutaArchivosBrigadistas,
            $rutaFisicaFirmaHseCopiada,
            $directorioVersionHseCreado,
            'firma_hse.png'
        );
    }

    // Actualizar la información principal del expediente.
    // La versión, la persona y la firma histórica se conservan.

    $sqlActualizarBrigadista = "
    UPDATE hse_brigadista
    SET
        FK_estado_expediente = ?,
        nombres_completos = ?,
        FK_area_trabajo = ?,
        area_trabajo = ?,
        cargo_actual = ?,
        fecha_ingreso_brigada = ?,
        antiguedad_empresa = ?,
        telefono_contacto = ?,
        FK_grupo_sanguineo = ?,
        tiene_experiencia = ?,
        exp_organizacion = ?,
        exp_areas_otra = ?,
        FK_rol_brigada = ?,
        lider_ha_liderado = ?,
        form_recibida_otra = ?,
        acepta_proteccion_datos = 1,
        acepta_declaracion = 1,
        usuario_actualizacion = ?,
        fc_actualizacion = NOW()
    WHERE PK_brigadista = ?
      AND numero_version = ?
      AND es_version_actual = 1
";

    $stmtBrigadista = mysqli_prepare(
        $conBrigadistas,
        $sqlActualizarBrigadista
    );

    if (!$stmtBrigadista) {
        throw new RuntimeException(
            'No fue posible preparar la actualización del expediente.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtBrigadista,
        'isisssssiissiissii',
        $idEstadoExpediente,
        $nombresCompletos,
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
        $usuarioSesion,
        $idBrigadista,
        $numeroVersionEditar
    );

    if (!mysqli_stmt_execute($stmtBrigadista)) {
        mysqli_stmt_close(
            $stmtBrigadista
        );

        throw new RuntimeException(
            'No fue posible actualizar el expediente.'
        );
    }

    if (mysqli_stmt_affected_rows($stmtBrigadista) < 0) {
        mysqli_stmt_close(
            $stmtBrigadista
        );

        throw new RuntimeException(
            'No fue posible comprobar la actualización del expediente.'
        );
    }



    mysqli_stmt_close(
        $stmtBrigadista
    );

    // Actualizar el contacto de emergencia existente.

    $sqlContacto = "
    UPDATE hse_contacto_emergencia
    SET
        nombre_contacto = ?,
        parentesco = ?,
        telefono_emergencia = ?
    WHERE FK_brigadista = ?
";

    $stmtContacto = mysqli_prepare(
        $conBrigadistas,
        $sqlContacto
    );

    if (!$stmtContacto) {
        throw new RuntimeException(
            'No fue posible preparar la actualización del contacto.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtContacto,
        'sssi',
        $nombreContacto,
        $parentesco,
        $telefonoEmergencia,
        $idBrigadista
    );

    if (!mysqli_stmt_execute($stmtContacto)) {
        mysqli_stmt_close(
            $stmtContacto
        );

        throw new RuntimeException(
            'No fue posible actualizar el contacto de emergencia.'
        );
    }

    if (mysqli_stmt_affected_rows($stmtContacto) < 0) {
        mysqli_stmt_close(
            $stmtContacto
        );

        throw new RuntimeException(
            'No fue posible comprobar la actualización del contacto.'
        );
    }

    mysqli_stmt_close(
        $stmtContacto
    );


    // Reemplazar las áreas de experiencia del expediente.

    $sqlEliminarExperiencia = "
    DELETE FROM hse_brigadista_experiencia
    WHERE FK_brigadista = ?
";

    $stmtEliminarExperiencia = mysqli_prepare(
        $conBrigadistas,
        $sqlEliminarExperiencia
    );

    if (!$stmtEliminarExperiencia) {
        throw new RuntimeException(
            'No fue posible preparar la actualización de experiencia.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtEliminarExperiencia,
        'i',
        $idBrigadista
    );

    if (!mysqli_stmt_execute($stmtEliminarExperiencia)) {
        mysqli_stmt_close(
            $stmtEliminarExperiencia
        );

        throw new RuntimeException(
            'No fue posible limpiar la experiencia anterior.'
        );
    }

    mysqli_stmt_close(
        $stmtEliminarExperiencia
    );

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
                'No fue posible preparar las áreas de experiencia.'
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

            if (!mysqli_stmt_execute($stmtExperiencia)) {
                mysqli_stmt_close(
                    $stmtExperiencia
                );

                throw new RuntimeException(
                    'No fue posible guardar las áreas de experiencia.'
                );
            }
        }

        mysqli_stmt_close(
            $stmtExperiencia
        );
    }


    $sqlEliminarFormacion = "
    DELETE FROM hse_brigadista_formacion
    WHERE FK_brigadista = ?
";

    $stmtEliminarFormacion = mysqli_prepare(
        $conBrigadistas,
        $sqlEliminarFormacion
    );

    if (!$stmtEliminarFormacion) {
        throw new RuntimeException(
            'No fue posible preparar la actualización de formación.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtEliminarFormacion,
        'i',
        $idBrigadista
    );

    if (!mysqli_stmt_execute($stmtEliminarFormacion)) {
        mysqli_stmt_close(
            $stmtEliminarFormacion
        );

        throw new RuntimeException(
            'No fue posible limpiar la formación anterior.'
        );
    }

    mysqli_stmt_close(
        $stmtEliminarFormacion
    );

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

        if (!mysqli_stmt_execute($stmtFormacion)) {
            mysqli_stmt_close(
                $stmtFormacion
            );

            throw new RuntimeException(
                'No fue posible guardar la formación.'
            );
        }
    }

    mysqli_stmt_close(
        $stmtFormacion
    );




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
    ON DUPLICATE KEY UPDATE
        FK_estado_participacion =
            VALUES(FK_estado_participacion),
        FK_persona_hse =
            VALUES(FK_persona_hse),
        responsable_hse =
            VALUES(responsable_hse),
        firma_hse =
            COALESCE(
                VALUES(firma_hse),
                firma_hse
            ),
        observacion_hse =
            VALUES(observacion_hse),
        fc_actualizacion = NOW()
";

    $stmtValidacionHse = mysqli_prepare(
        $conBrigadistas,
        $sqlValidacionHse
    );

    if (!$stmtValidacionHse) {
        throw new RuntimeException(
            'No fue posible preparar la actualización de la validación HSE.'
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
            'No fue posible actualizar la validación HSE.'
        );
    }

    mysqli_stmt_close(
        $stmtValidacionHse
    );


    $codigoEvento = generarUuidV4();

    $sqlAccionEdicion = "
    SELECT
        PK_accion_auditoria
    FROM cat_accion_auditoria
    WHERE codigo_accion = 'EDICION'
    LIMIT 1
";

    $resultadoAccionEdicion = mysqli_query(
        $conBrigadistas,
        $sqlAccionEdicion
    );

    if (!$resultadoAccionEdicion) {
        throw new RuntimeException(
            'No fue posible consultar la acción EDICION.'
        );
    }

    $accionEdicion = mysqli_fetch_assoc(
        $resultadoAccionEdicion
    );

    mysqli_free_result(
        $resultadoAccionEdicion
    );

    if (!$accionEdicion) {
        throw new RuntimeException(
            'No se encontró la acción EDICION.'
        );
    }

    $idAccionEdicion = (int) (
        $accionEdicion['PK_accion_auditoria']
    );

    $detalleEdicion =
        'Actualización de la versión ' .
        (int) $numeroVersionEditar .
        ' del expediente.';

    $sqlAuditoriaEdicion = "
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

    $stmtAuditoriaEdicion = mysqli_prepare(
        $conBrigadistas,
        $sqlAuditoriaEdicion
    );

    if (!$stmtAuditoriaEdicion) {
        throw new RuntimeException(
            'No fue posible preparar la auditoría de edición.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtAuditoriaEdicion,
        'iisss',
        $idBrigadista,
        $idAccionEdicion,
        $codigoEvento,
        $usuarioSesion,
        $detalleEdicion
    );

    if (!mysqli_stmt_execute($stmtAuditoriaEdicion)) {
        mysqli_stmt_close(
            $stmtAuditoriaEdicion
        );

        throw new RuntimeException(
            'No fue posible registrar la auditoría de edición.'
        );
    }

    mysqli_stmt_close(
        $stmtAuditoriaEdicion
    );

    $registrarAuditoriaDecision = (
        $estadoParticipacionAnterior !==
        $idEstadoParticipacion &&
        (
            $idEstadoParticipacion === 1 ||
            $idEstadoParticipacion === 2
        )
    );

    if ($registrarAuditoriaDecision) {
        $codigoAccionDecision =
            $idEstadoParticipacion === 1
            ? 'APROBACION'
            : 'NO_APROBACION';

        $detalleDecision =
            $idEstadoParticipacion === 1
            ? 'Aprobación del brigadista y cierre del expediente.'
            : 'No aprobación del brigadista y cierre del expediente.';

        $valorAnteriorDecision = 'Pendiente';

        if ($estadoParticipacionAnterior === 1) {
            $valorAnteriorDecision = 'Aprobado';
        }

        if ($estadoParticipacionAnterior === 2) {
            $valorAnteriorDecision = 'No aprobado';
        }

        $valorNuevoDecision =
            $idEstadoParticipacion === 1
            ? 'Aprobado'
            : 'No aprobado';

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
                'No fue posible preparar la acción de decisión HSE.'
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
                'No fue posible consultar la acción de decisión HSE.'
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
                'No se encontró la acción de decisión HSE.'
            );
        }

        $idAccionDecision = (int) (
            $accionDecision['PK_accion_auditoria']
        );

        $campoDecision =
            'FK_estado_participacion';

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
                'No fue posible preparar la auditoría de decisión HSE.'
            );
        }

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
                'No fue posible registrar la auditoría de decisión HSE.'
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

    if ($modoPrueba) {
        mysqli_rollback($conBrigadistas);

        eliminarArchivoTemporal(
            $rutaFisicaFirmaHseCopiada
        );

        eliminarArchivoTemporal(
            $rutaFisicaFirmaCopiada
        );

        eliminarDirectoriosVacios(
            $directorioVersionHseCreado,
            $rutaArchivosBrigadistas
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
            false,
            'La actualización completa fue probada correctamente. No se guardaron cambios.',
            array(
                'modo_prueba' => true,
                'id_brigadista' => $idBrigadista,
                'numero_version' =>
                (int) $numeroVersionEditar,
                'estado_actual' =>
                $estadoExpedienteActual,
                'estado_solicitado' =>
                $nombreEstadoExpediente,
                'estado_participacion_anterior' =>
                $estadoParticipacionAnterior,
                'estado_participacion_solicitado' =>
                $idEstadoParticipacion,
                'auditoria_edicion' => true,
                'auditoria_decision' =>
                $registrarAuditoriaDecision,
                'estado_operativo_inicial_creado' =>
                $estadoOperativoInicialCreado,
                'codigo_evento' =>
                $codigoEvento,
                'firma_hse_temporal' =>
                $firmaHse !== null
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
            (int) $numeroVersionEditar,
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
