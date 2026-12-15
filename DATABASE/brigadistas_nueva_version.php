<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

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

function generarUuidV4(): string
{
    $datosUuid = random_bytes(16);

    $datosUuid[6] = chr(
        (ord($datosUuid[6]) & 0x0f) | 0x40
    );

    $datosUuid[8] = chr(
        (ord($datosUuid[8]) & 0x3f) | 0x80
    );

    return vsprintf(
        '%s%s-%s-%s-%s-%s%s%s',
        str_split(
            bin2hex($datosUuid),
            4
        )
    );
}

function cerrarConexion(
    $conexion
): void {
    if ($conexion instanceof mysqli) {
        mysqli_close($conexion);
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

$contenido = file_get_contents(
    'php://input'
);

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

$idBrigadistaBase = filter_var(
    $datos['id_brigadista'] ?? null,
    FILTER_VALIDATE_INT
);

$modoPrueba = (
    isset($datos['modo_prueba']) &&
    (int) $datos['modo_prueba'] === 1
);

if (
    $idBrigadistaBase === false ||
    $idBrigadistaBase === null ||
    $idBrigadistaBase <= 0
) {
    responderJson(
        true,
        'El expediente base no es válido.',
        array(),
        400
    );
}

require_once('../CONFIG/sys.roles.php');
require_once('../CONFIG/sys.brigadistas.php');
require_once('../CONFIG/sys.brigadistas.archivos.php');

if (
    !isset($conRoles) ||
    !($conRoles instanceof mysqli) ||
    !isset($conBrigadistas) ||
    !($conBrigadistas instanceof mysqli)
) {
    cerrarConexion(
        $conRoles ?? null
    );

    cerrarConexion(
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
    cerrarConexion(
        $conRoles
    );

    cerrarConexion(
        $conBrigadistas
    );

    responderJson(
        true,
        'No se encuentra configurado el almacenamiento de firmas.',
        array(),
        500
    );
}

if (
    !mysqli_set_charset(
        $conRoles,
        'utf8mb4'
    )
) {
    cerrarConexion(
        $conRoles
    );

    cerrarConexion(
        $conBrigadistas
    );

    responderJson(
        true,
        'No fue posible preparar la conexión a Roles.',
        array(),
        500
    );
}

if (
    !mysqli_set_charset(
        $conBrigadistas,
        'utf8mb4'
    )
) {
    cerrarConexion(
        $conRoles
    );

    cerrarConexion(
        $conBrigadistas
    );

    responderJson(
        true,
        'No fue posible preparar la conexión a Brigadistas.',
        array(),
        500
    );
}

$rutaFisicaFirmaCopiada = null;
$directorioVersionCreado = null;

mysqli_begin_transaction(
    $conBrigadistas
);

try {
    $sqlExpedienteBase = "
        SELECT
            b.PK_brigadista,
            b.FK_persona,
            b.numero_version,
            b.es_version_actual,
            b.FK_brigadista_anterior,
            b.identificacion,
            ee.nombre_estado AS estado_expediente
        FROM hse_brigadista AS b
        INNER JOIN cat_estado_expediente AS ee
            ON ee.PK_estado_expediente =
                b.FK_estado_expediente
        WHERE b.PK_brigadista = ?
        LIMIT 1
        FOR UPDATE
    ";

    $stmtExpedienteBase = mysqli_prepare(
        $conBrigadistas,
        $sqlExpedienteBase
    );

    if (!$stmtExpedienteBase) {
        throw new RuntimeException(
            'No fue posible preparar la consulta del expediente base.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtExpedienteBase,
        'i',
        $idBrigadistaBase
    );

    if (!mysqli_stmt_execute($stmtExpedienteBase)) {
        mysqli_stmt_close(
            $stmtExpedienteBase
        );

        throw new RuntimeException(
            'No fue posible bloquear el expediente base.'
        );
    }

    $resultadoExpedienteBase =
        mysqli_stmt_get_result(
            $stmtExpedienteBase
        );

    $expedienteBase = mysqli_fetch_assoc(
        $resultadoExpedienteBase
    );

    mysqli_stmt_close(
        $stmtExpedienteBase
    );

    if (!$expedienteBase) {
        throw new DomainException(
            'El expediente base no existe.'
        );
    }

    $estadoExpedienteBase = strtoupper(
        trim(
            (string) $expedienteBase['estado_expediente']
        )
    );

    if (
        $estadoExpedienteBase !== 'CERRADO'
    ) {
        throw new DomainException(
            'Solo se puede crear una nueva versión desde un expediente CERRADO.'
        );
    }

    if (
        (int) $expedienteBase['es_version_actual'] !== 1
    ) {
        throw new DomainException(
            'El expediente seleccionado ya no es la versión actual.'
        );
    }

    $referenciaPersona = trim(
        (string) $expedienteBase['FK_persona']
    );

    $identificacion = trim(
        (string) $expedienteBase['identificacion']
    );

    $numeroVersionActual = (int) (
        $expedienteBase['numero_version']
    );

    $sqlUltimaVersion = "
    SELECT
        COALESCE(
            MAX(numero_version),
            0
        ) AS ultima_version
    FROM hse_brigadista
    WHERE FK_persona = ?
";

    $stmtUltimaVersion = mysqli_prepare(
        $conBrigadistas,
        $sqlUltimaVersion
    );

    if (!$stmtUltimaVersion) {
        throw new RuntimeException(
            'No fue posible preparar el cálculo de la nueva versión.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtUltimaVersion,
        's',
        $referenciaPersona
    );

    if (!mysqli_stmt_execute($stmtUltimaVersion)) {
        mysqli_stmt_close(
            $stmtUltimaVersion
        );

        throw new RuntimeException(
            'No fue posible calcular la nueva versión.'
        );
    }

    $resultadoUltimaVersion =
        mysqli_stmt_get_result(
            $stmtUltimaVersion
        );

    $ultimaVersion = mysqli_fetch_assoc(
        $resultadoUltimaVersion
    );

    mysqli_stmt_close(
        $stmtUltimaVersion
    );

    if (!$ultimaVersion) {
        throw new RuntimeException(
            'No fue posible obtener la última versión registrada.'
        );
    }

    $numeroVersionMaxima = (int) (
        $ultimaVersion['ultima_version']
    );

    if (
        $numeroVersionMaxima <
        $numeroVersionActual
    ) {
        throw new DomainException(
            'El historial de versiones del expediente es inconsistente.'
        );
    }

    $numeroNuevaVersion =
        $numeroVersionMaxima + 1;

    if (
        $referenciaPersona === '' ||
        $identificacion === '' ||
        $numeroVersionActual < 0
    ) {
        throw new DomainException(
            'Los datos del expediente base están incompletos.'
        );
    }

    $sqlFirmaTrabajador = "
    SELECT
        firm_p
    FROM persona
    WHERE ci_p = ?
    LIMIT 1
";

    $stmtFirmaTrabajador = mysqli_prepare(
        $conRoles,
        $sqlFirmaTrabajador
    );

    if (!$stmtFirmaTrabajador) {
        throw new RuntimeException(
            'No fue posible preparar la consulta de la firma del trabajador.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtFirmaTrabajador,
        's',
        $identificacion
    );

    if (!mysqli_stmt_execute($stmtFirmaTrabajador)) {
        mysqli_stmt_close(
            $stmtFirmaTrabajador
        );

        throw new RuntimeException(
            'No fue posible consultar la firma del trabajador.'
        );
    }

    $resultadoFirmaTrabajador =
        mysqli_stmt_get_result(
            $stmtFirmaTrabajador
        );

    $personaFirma = mysqli_fetch_assoc(
        $resultadoFirmaTrabajador
    );

    mysqli_stmt_close(
        $stmtFirmaTrabajador
    );

    if (!$personaFirma) {
        throw new DomainException(
            'El colaborador no existe en Roles.'
        );
    }

    $referenciaFirmaTrabajador = trim(
        (string) (
            $personaFirma['firm_p'] ?? ''
        )
    );

    if (
        $referenciaFirmaTrabajador === '' ||
        strcasecmp(
            $referenciaFirmaTrabajador,
            'N/A'
        ) === 0
    ) {
        throw new DomainException(
            'El colaborador no tiene una firma disponible en Roles.'
        );
    }

    $sqlVersionExistente = "
        SELECT
            PK_brigadista,
            numero_version,
            es_version_actual
        FROM hse_brigadista
        WHERE FK_persona = ?
          AND numero_version = ?
        LIMIT 1
        FOR UPDATE
    ";

    $stmtVersionExistente = mysqli_prepare(
        $conBrigadistas,
        $sqlVersionExistente
    );

    if (!$stmtVersionExistente) {
        throw new RuntimeException(
            'No fue posible comprobar la nueva versión.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtVersionExistente,
        'si',
        $referenciaPersona,
        $numeroNuevaVersion
    );

    if (!mysqli_stmt_execute($stmtVersionExistente)) {
        mysqli_stmt_close(
            $stmtVersionExistente
        );

        throw new RuntimeException(
            'No fue posible comprobar la nueva versión.'
        );
    }

    $resultadoVersionExistente =
        mysqli_stmt_get_result(
            $stmtVersionExistente
        );

    $versionExistente = mysqli_fetch_assoc(
        $resultadoVersionExistente
    );

    mysqli_stmt_close(
        $stmtVersionExistente
    );

    if ($versionExistente) {
        throw new DomainException(
            'La nueva versión ya existe para este colaborador.'
        );
    }

    $sqlEstadosVersion = "
    SELECT
        PK_estado_expediente,
        nombre_estado
    FROM cat_estado_expediente
    WHERE nombre_estado IN (
        'BORRADOR',
        'REEMPLAZADO'
    )
";

    $resultadoEstadosVersion = mysqli_query(
        $conBrigadistas,
        $sqlEstadosVersion
    );

    if (!$resultadoEstadosVersion) {
        throw new RuntimeException(
            'No fue posible consultar los estados de versionado.'
        );
    }

    $idEstadoBorrador = 0;
    $idEstadoReemplazado = 0;

    while (
        $filaEstado = mysqli_fetch_assoc(
            $resultadoEstadosVersion
        )
    ) {
        $nombreEstado = strtoupper(
            trim(
                (string) $filaEstado['nombre_estado']
            )
        );

        if ($nombreEstado === 'BORRADOR') {
            $idEstadoBorrador = (int) (
                $filaEstado['PK_estado_expediente']
            );
        }

        if ($nombreEstado === 'REEMPLAZADO') {
            $idEstadoReemplazado = (int) (
                $filaEstado['PK_estado_expediente']
            );
        }
    }

    mysqli_free_result(
        $resultadoEstadosVersion
    );

    if (
        $idEstadoBorrador <= 0 ||
        $idEstadoReemplazado <= 0
    ) {
        throw new RuntimeException(
            'No se encontraron los estados requeridos para crear la nueva versión.'
        );
    }

    $sqlReemplazarVersionBase = "
    UPDATE hse_brigadista
    SET
        FK_estado_expediente = ?,
        es_version_actual = 0,
        usuario_actualizacion = ?,
        fc_actualizacion = NOW()
    WHERE PK_brigadista = ?
      AND es_version_actual = 1
";

    $stmtReemplazarVersionBase = mysqli_prepare(
        $conBrigadistas,
        $sqlReemplazarVersionBase
    );

    if (!$stmtReemplazarVersionBase) {
        throw new RuntimeException(
            'No fue posible preparar el reemplazo de la versión actual.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtReemplazarVersionBase,
        'isi',
        $idEstadoReemplazado,
        $usuarioSesion,
        $idBrigadistaBase
    );

    if (
        !mysqli_stmt_execute(
            $stmtReemplazarVersionBase
        )
    ) {
        mysqli_stmt_close(
            $stmtReemplazarVersionBase
        );

        throw new RuntimeException(
            'No fue posible reemplazar temporalmente la versión actual.'
        );
    }

    if (
        mysqli_stmt_affected_rows(
            $stmtReemplazarVersionBase
        ) !== 1
    ) {
        mysqli_stmt_close(
            $stmtReemplazarVersionBase
        );

        throw new DomainException(
            'El expediente base cambió y ya no puede generar una nueva versión.'
        );
    }

    mysqli_stmt_close(
        $stmtReemplazarVersionBase
    );

    $sqlCrearNuevaVersion = "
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
    )
    SELECT
        FK_persona,
        ?,
        ?,
        1,
        PK_brigadista,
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
        NULL,
        ?
    FROM hse_brigadista
    WHERE PK_brigadista = ?
    LIMIT 1
";

    $stmtCrearNuevaVersion = mysqli_prepare(
        $conBrigadistas,
        $sqlCrearNuevaVersion
    );

    if (!$stmtCrearNuevaVersion) {
        throw new RuntimeException(
            'No fue posible preparar la creación de la nueva versión.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtCrearNuevaVersion,
        'iisi',
        $numeroNuevaVersion,
        $idEstadoBorrador,
        $usuarioSesion,
        $idBrigadistaBase
    );

    if (
        !mysqli_stmt_execute(
            $stmtCrearNuevaVersion
        )
    ) {
        mysqli_stmt_close(
            $stmtCrearNuevaVersion
        );

        throw new RuntimeException(
            'No fue posible crear temporalmente la nueva versión.'
        );
    }

    $idNuevaVersion = (int) mysqli_insert_id(
        $conBrigadistas
    );

    mysqli_stmt_close(
        $stmtCrearNuevaVersion
    );

    if ($idNuevaVersion <= 0) {
        throw new RuntimeException(
            'No fue posible obtener el identificador de la nueva versión.'
        );
    }

    $firmaTrabajadorNuevaVersion =
        copiarFirmaHistorica(
            $referenciaFirmaTrabajador,
            $identificacion,
            $numeroNuevaVersion,
            $rutaFirmasRoles,
            $rutaArchivosBrigadistas,
            $rutaFisicaFirmaCopiada,
            $directorioVersionCreado,
            'firma_trabajador.png'
        );

    $sqlActualizarFirmaNuevaVersion = "
    UPDATE hse_brigadista
    SET
        firma_trabajador = ?,
        usuario_actualizacion = ?,
        fc_actualizacion = NOW()
    WHERE PK_brigadista = ?
      AND numero_version = ?
      AND es_version_actual = 1
";

    $stmtActualizarFirmaNuevaVersion =
        mysqli_prepare(
            $conBrigadistas,
            $sqlActualizarFirmaNuevaVersion
        );

    if (!$stmtActualizarFirmaNuevaVersion) {
        throw new RuntimeException(
            'No fue posible preparar la firma de la nueva versión.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtActualizarFirmaNuevaVersion,
        'ssii',
        $firmaTrabajadorNuevaVersion,
        $usuarioSesion,
        $idNuevaVersion,
        $numeroNuevaVersion
    );

    if (
        !mysqli_stmt_execute(
            $stmtActualizarFirmaNuevaVersion
        )
    ) {
        mysqli_stmt_close(
            $stmtActualizarFirmaNuevaVersion
        );

        throw new RuntimeException(
            'No fue posible registrar la firma de la nueva versión.'
        );
    }

    if (
        mysqli_stmt_affected_rows(
            $stmtActualizarFirmaNuevaVersion
        ) !== 1
    ) {
        mysqli_stmt_close(
            $stmtActualizarFirmaNuevaVersion
        );

        throw new RuntimeException(
            'No fue posible comprobar la firma de la nueva versión.'
        );
    }

    mysqli_stmt_close(
        $stmtActualizarFirmaNuevaVersion
    );

    $sqlCopiarContacto = "
    INSERT INTO hse_contacto_emergencia (
        FK_brigadista,
        nombre_contacto,
        parentesco,
        telefono_emergencia
    )
    SELECT
        ?,
        nombre_contacto,
        parentesco,
        telefono_emergencia
    FROM hse_contacto_emergencia
    WHERE FK_brigadista = ?
";

    $stmtCopiarContacto = mysqli_prepare(
        $conBrigadistas,
        $sqlCopiarContacto
    );

    if (!$stmtCopiarContacto) {
        throw new RuntimeException(
            'No fue posible preparar la copia del contacto.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtCopiarContacto,
        'ii',
        $idNuevaVersion,
        $idBrigadistaBase
    );

    if (!mysqli_stmt_execute($stmtCopiarContacto)) {
        mysqli_stmt_close(
            $stmtCopiarContacto
        );

        throw new RuntimeException(
            'No fue posible copiar el contacto de emergencia.'
        );
    }

    if (
        mysqli_stmt_affected_rows(
            $stmtCopiarContacto
        ) !== 1
    ) {
        mysqli_stmt_close(
            $stmtCopiarContacto
        );

        throw new DomainException(
            'El expediente base no tiene un contacto de emergencia válido.'
        );
    }

    mysqli_stmt_close(
        $stmtCopiarContacto
    );

    $sqlCopiarExperiencia = "
    INSERT INTO hse_brigadista_experiencia (
        FK_brigadista,
        FK_area_exp
    )
    SELECT
        ?,
        FK_area_exp
    FROM hse_brigadista_experiencia
    WHERE FK_brigadista = ?
";

    $stmtCopiarExperiencia = mysqli_prepare(
        $conBrigadistas,
        $sqlCopiarExperiencia
    );

    if (!$stmtCopiarExperiencia) {
        throw new RuntimeException(
            'No fue posible preparar la copia de experiencia.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtCopiarExperiencia,
        'ii',
        $idNuevaVersion,
        $idBrigadistaBase
    );

    if (!mysqli_stmt_execute($stmtCopiarExperiencia)) {
        mysqli_stmt_close(
            $stmtCopiarExperiencia
        );

        throw new RuntimeException(
            'No fue posible copiar la experiencia.'
        );
    }

    $totalExperienciaCopiada =
        mysqli_stmt_affected_rows(
            $stmtCopiarExperiencia
        );

    mysqli_stmt_close(
        $stmtCopiarExperiencia
    );

    $sqlCopiarFormacion = "
    INSERT INTO hse_brigadista_formacion (
        FK_brigadista,
        FK_tipo_form
    )
    SELECT
        ?,
        FK_tipo_form
    FROM hse_brigadista_formacion
    WHERE FK_brigadista = ?
";

    $stmtCopiarFormacion = mysqli_prepare(
        $conBrigadistas,
        $sqlCopiarFormacion
    );

    if (!$stmtCopiarFormacion) {
        throw new RuntimeException(
            'No fue posible preparar la copia de formación.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtCopiarFormacion,
        'ii',
        $idNuevaVersion,
        $idBrigadistaBase
    );

    if (!mysqli_stmt_execute($stmtCopiarFormacion)) {
        mysqli_stmt_close(
            $stmtCopiarFormacion
        );

        throw new RuntimeException(
            'No fue posible copiar la formación.'
        );
    }

    $totalFormacionCopiada =
        mysqli_stmt_affected_rows(
            $stmtCopiarFormacion
        );

    mysqli_stmt_close(
        $stmtCopiarFormacion
    );

    if ($totalFormacionCopiada <= 0) {
        throw new DomainException(
            'El expediente base no tiene formación registrada.'
        );
    }

    $sqlEstadoPendiente = "
    SELECT
        PK_estado_part
    FROM cat_estado_participacion
    WHERE estado = 'Pendiente'
    LIMIT 1
";

    $resultadoEstadoPendiente = mysqli_query(
        $conBrigadistas,
        $sqlEstadoPendiente
    );

    if (!$resultadoEstadoPendiente) {
        throw new RuntimeException(
            'No fue posible consultar el estado Pendiente.'
        );
    }

    $estadoPendiente = mysqli_fetch_assoc(
        $resultadoEstadoPendiente
    );

    mysqli_free_result(
        $resultadoEstadoPendiente
    );

    if (!$estadoPendiente) {
        throw new RuntimeException(
            'No se encontró el estado Pendiente.'
        );
    }

    $idEstadoPendiente = (int) (
        $estadoPendiente['PK_estado_part']
    );

    $sqlUsuarioResponsable = "
    SELECT
        PK_persona,
        nom_p,
        ap_p
    FROM persona
    WHERE ci_p = ?
    LIMIT 1
";

    $stmtUsuarioResponsable = mysqli_prepare(
        $conRoles,
        $sqlUsuarioResponsable
    );

    if (!$stmtUsuarioResponsable) {
        throw new RuntimeException(
            'No fue posible preparar la consulta del responsable.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtUsuarioResponsable,
        's',
        $identificacionSesion
    );

    if (!mysqli_stmt_execute($stmtUsuarioResponsable)) {
        mysqli_stmt_close(
            $stmtUsuarioResponsable
        );

        throw new RuntimeException(
            'No fue posible consultar al responsable.'
        );
    }

    $resultadoUsuarioResponsable =
        mysqli_stmt_get_result(
            $stmtUsuarioResponsable
        );

    $usuarioResponsable = mysqli_fetch_assoc(
        $resultadoUsuarioResponsable
    );

    mysqli_stmt_close(
        $stmtUsuarioResponsable
    );

    if (!$usuarioResponsable) {
        throw new DomainException(
            'El usuario autenticado no existe en Roles.'
        );
    }

    $referenciaResponsable = trim(
        (string) $usuarioResponsable['PK_persona']
    );

    $nombreResponsable = trim(
        (string) $usuarioResponsable['nom_p'] .
            ' ' .
            (string) $usuarioResponsable['ap_p']
    );

    if (
        $referenciaResponsable === '' ||
        $nombreResponsable === ''
    ) {
        throw new DomainException(
            'Los datos del responsable están incompletos.'
        );
    }

    $sqlValidacionPendiente = "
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
        NULL,
        NULL
    )
";

    $stmtValidacionPendiente = mysqli_prepare(
        $conBrigadistas,
        $sqlValidacionPendiente
    );

    if (!$stmtValidacionPendiente) {
        throw new RuntimeException(
            'No fue posible preparar la validación pendiente.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtValidacionPendiente,
        'iiss',
        $idNuevaVersion,
        $idEstadoPendiente,
        $referenciaResponsable,
        $nombreResponsable
    );

    if (!mysqli_stmt_execute($stmtValidacionPendiente)) {
        mysqli_stmt_close(
            $stmtValidacionPendiente
        );

        throw new RuntimeException(
            'No fue posible crear la validación pendiente.'
        );
    }

    mysqli_stmt_close(
        $stmtValidacionPendiente
    );

    $codigoEvento = generarUuidV4();

    $sqlAccionesVersion = "
    SELECT
        PK_accion_auditoria,
        codigo_accion
    FROM cat_accion_auditoria
    WHERE codigo_accion IN (
        'REEMPLAZO',
        'NUEVA_VERSION'
    )
";

    $resultadoAccionesVersion = mysqli_query(
        $conBrigadistas,
        $sqlAccionesVersion
    );

    if (!$resultadoAccionesVersion) {
        throw new RuntimeException(
            'No fue posible consultar las acciones de versionado.'
        );
    }

    $idAccionReemplazo = 0;
    $idAccionNuevaVersion = 0;

    while (
        $filaAccion = mysqli_fetch_assoc(
            $resultadoAccionesVersion
        )
    ) {
        $codigoAccion = strtoupper(
            trim(
                (string) $filaAccion['codigo_accion']
            )
        );

        if ($codigoAccion === 'REEMPLAZO') {
            $idAccionReemplazo = (int) (
                $filaAccion['PK_accion_auditoria']
            );
        }

        if ($codigoAccion === 'NUEVA_VERSION') {
            $idAccionNuevaVersion = (int) (
                $filaAccion['PK_accion_auditoria']
            );
        }
    }

    mysqli_free_result(
        $resultadoAccionesVersion
    );

    if (
        $idAccionReemplazo <= 0 ||
        $idAccionNuevaVersion <= 0
    ) {
        throw new RuntimeException(
            'No se encontraron las acciones requeridas para el versionado.'
        );
    }

    $sqlAuditoriaVersion = "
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

    $stmtAuditoriaVersion = mysqli_prepare(
        $conBrigadistas,
        $sqlAuditoriaVersion
    );

    if (!$stmtAuditoriaVersion) {
        throw new RuntimeException(
            'No fue posible preparar las auditorías de versionado.'
        );
    }

    $campoReemplazo = 'es_version_actual';
    $valorAnteriorReemplazo = '1';
    $valorNuevoReemplazo = '0';

    $detalleReemplazo =
        'La versión ' .
        $numeroVersionActual .
        ' fue reemplazada por la versión ' .
        $numeroNuevaVersion .
        '.';

    mysqli_stmt_bind_param(
        $stmtAuditoriaVersion,
        'iissssss',
        $idBrigadistaBase,
        $idAccionReemplazo,
        $codigoEvento,
        $campoReemplazo,
        $valorAnteriorReemplazo,
        $valorNuevoReemplazo,
        $usuarioSesion,
        $detalleReemplazo
    );

    if (!mysqli_stmt_execute($stmtAuditoriaVersion)) {
        mysqli_stmt_close(
            $stmtAuditoriaVersion
        );

        throw new RuntimeException(
            'No fue posible registrar el reemplazo de la versión anterior.'
        );
    }

    $campoNuevaVersion = 'numero_version';
    $valorAnteriorNuevaVersion =
        (string) $numeroVersionActual;
    $valorNuevaVersion =
        (string) $numeroNuevaVersion;

    $detalleNuevaVersion =
        'Creación de la versión ' .
        $numeroNuevaVersion .
        ' a partir de la versión ' .
        $numeroVersionActual .
        '.';

    mysqli_stmt_bind_param(
        $stmtAuditoriaVersion,
        'iissssss',
        $idNuevaVersion,
        $idAccionNuevaVersion,
        $codigoEvento,
        $campoNuevaVersion,
        $valorAnteriorNuevaVersion,
        $valorNuevaVersion,
        $usuarioSesion,
        $detalleNuevaVersion
    );

    if (!mysqli_stmt_execute($stmtAuditoriaVersion)) {
        mysqli_stmt_close(
            $stmtAuditoriaVersion
        );

        throw new RuntimeException(
            'No fue posible registrar la creación de la nueva versión.'
        );
    }

    mysqli_stmt_close(
        $stmtAuditoriaVersion
    );

    if ($modoPrueba) {
        mysqli_rollback(
            $conBrigadistas
        );

        eliminarArchivoTemporal(
            $rutaFisicaFirmaCopiada
        );

        eliminarDirectoriosVacios(
            $directorioVersionCreado,
            $rutaArchivosBrigadistas
        );

        cerrarConexion(
            $conRoles
        );

        cerrarConexion(
            $conBrigadistas
        );

        responderJson(
            false,
            'La nueva versión fue probada correctamente. No se realizaron cambios.',
            array(
                'modo_prueba' => true,
                'id_brigadista_base' =>
                (int) $idBrigadistaBase,
                'version_base' =>
                $numeroVersionActual,
                'ultima_version_historica' =>
                $numeroVersionMaxima,
                'nueva_version' =>
                $numeroNuevaVersion,
                'id_temporal_nueva_version' =>
                $idNuevaVersion,
                'version_base_reemplazada' => true,
                'nueva_version_borrador' => true,
                'contacto_copiado' => true,
                'experiencia_copiada' =>
                $totalExperienciaCopiada,
                'formacion_copiada' =>
                $totalFormacionCopiada,
                'validacion_pendiente_creada' => true,
                'firma_trabajador_copiada' => true,
                'auditorias_creadas' => true,
                'codigo_evento' =>
                $codigoEvento,
                'rollback' => true
            ),
            200
        );
    }

    if (!mysqli_commit($conBrigadistas)) {
        throw new RuntimeException(
            'No fue posible confirmar la creación de la nueva versión.'
        );
    }

    cerrarConexion(
        $conRoles
    );

    cerrarConexion(
        $conBrigadistas
    );

    responderJson(
        false,
        'La versión ' .
            $numeroNuevaVersion .
            ' fue creada correctamente como borrador.',
        array(
            'modo_prueba' => false,
            'id_brigadista_base' =>
            (int) $idBrigadistaBase,
            'id_nueva_version' =>
            $idNuevaVersion,
            'version_anterior' =>
            $numeroVersionActual,
            'ultima_version_historica' =>
            $numeroVersionMaxima,
            'nueva_version' =>
            $numeroNuevaVersion,
            'estado_version_anterior' =>
            'REEMPLAZADO',
            'estado_nueva_version' =>
            'BORRADOR',
            'estado_participacion' =>
            'Pendiente',
            'firma_trabajador_copiada' => true,
            'codigo_evento' =>
            $codigoEvento
        ),
        201
    );
} catch (DomainException $e) {
    mysqli_rollback(
        $conBrigadistas
    );

    eliminarArchivoTemporal(
        $rutaFisicaFirmaCopiada
    );

    eliminarDirectoriosVacios(
        $directorioVersionCreado,
        $rutaArchivosBrigadistas
    );

    cerrarConexion(
        $conRoles
    );

    cerrarConexion(
        $conBrigadistas
    );

    responderJson(
        true,
        $e->getMessage(),
        array(),
        409
    );
} catch (Throwable $e) {
    mysqli_rollback(
        $conBrigadistas
    );

    eliminarArchivoTemporal(
        $rutaFisicaFirmaCopiada
    );

    eliminarDirectoriosVacios(
        $directorioVersionCreado,
        $rutaArchivosBrigadistas
    );

    error_log(
        'Error al preparar nueva versión de Brigadistas: ' .
            $e->getMessage()
    );

    cerrarConexion(
        $conRoles
    );

    cerrarConexion(
        $conBrigadistas
    );

    responderJson(
        true,
        'No fue posible preparar la nueva versión.',
        array(),
        500
    );
}
