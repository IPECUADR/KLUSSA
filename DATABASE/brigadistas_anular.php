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

$idBrigadistaAnular = filter_var(
    $datos['id_brigadista'] ?? null,
    FILTER_VALIDATE_INT
);

$motivoAnulacion = trim(
    (string) (
        $datos['motivo'] ?? ''
    )
);

$modoPrueba = (
    isset($datos['modo_prueba']) &&
    (int) $datos['modo_prueba'] === 1
);

if (
    $idBrigadistaAnular === false ||
    $idBrigadistaAnular === null ||
    $idBrigadistaAnular <= 0
) {
    responderJson(
        true,
        'El expediente que desea anular no es válido.',
        array(),
        400
    );
}

if (
    $motivoAnulacion === '' ||
    mb_strlen($motivoAnulacion) < 10 ||
    mb_strlen($motivoAnulacion) > 500
) {
    responderJson(
        true,
        'Ingrese un motivo de anulación de entre 10 y 500 caracteres.',
        array(),
        400
    );
}


require_once('../CONFIG/sys.brigadistas.php');

if (
    !isset($conBrigadistas) ||
    !($conBrigadistas instanceof mysqli)
) {
    responderJson(
        true,
        'No fue posible establecer la conexión.',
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
        $conBrigadistas
    );

    responderJson(
        true,
        'No fue posible preparar la conexión.',
        array(),
        500
    );
}

mysqli_begin_transaction(
    $conBrigadistas
);

try {
    $sqlVersionActual = "
        SELECT
            b.PK_brigadista,
            b.FK_persona,
            b.numero_version,
            b.FK_brigadista_anterior,
            b.es_version_actual,
            ee.nombre_estado AS estado_expediente
        FROM hse_brigadista AS b
        INNER JOIN cat_estado_expediente AS ee
            ON ee.PK_estado_expediente =
                b.FK_estado_expediente
        WHERE b.PK_brigadista = ?
        LIMIT 1
        FOR UPDATE
    ";

    $stmtVersionActual = mysqli_prepare(
        $conBrigadistas,
        $sqlVersionActual
    );

    if (!$stmtVersionActual) {
        throw new RuntimeException(
            'No fue posible preparar la consulta del expediente.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtVersionActual,
        'i',
        $idBrigadistaAnular
    );

    if (!mysqli_stmt_execute($stmtVersionActual)) {
        mysqli_stmt_close(
            $stmtVersionActual
        );

        throw new RuntimeException(
            'No fue posible bloquear el expediente.'
        );
    }

    $resultadoVersionActual =
        mysqli_stmt_get_result(
            $stmtVersionActual
        );

    $versionActual = mysqli_fetch_assoc(
        $resultadoVersionActual
    );

    mysqli_stmt_close(
        $stmtVersionActual
    );

    if (!$versionActual) {
        throw new DomainException(
            'El expediente solicitado no existe.'
        );
    }

    $estadoVersionActual = strtoupper(
        trim(
            (string) $versionActual['estado_expediente']
        )
    );

    if ($estadoVersionActual !== 'BORRADOR') {
        throw new DomainException(
            'Solo se puede anular una versión actual en estado BORRADOR.'
        );
    }

    if (
        (int) $versionActual['es_version_actual'] !== 1
    ) {
        throw new DomainException(
            'El expediente seleccionado ya no es la versión actual.'
        );
    }

    $idVersionAnterior = (
        $versionActual['FK_brigadista_anterior'] !== null
    )
        ? (int) $versionActual['FK_brigadista_anterior']
        : 0;

    if ($idVersionAnterior <= 0) {
        throw new DomainException(
            'El expediente no tiene una versión anterior que pueda restaurarse.'
        );
    }

    $numeroVersionAnular = (int) (
        $versionActual['numero_version']
    );

    $referenciaPersona = trim(
        (string) $versionActual['FK_persona']
    );

    $sqlVersionAnterior = "
        SELECT
            b.PK_brigadista,
            b.FK_persona,
            b.numero_version,
            b.es_version_actual,
            ee.nombre_estado AS estado_expediente
        FROM hse_brigadista AS b
        INNER JOIN cat_estado_expediente AS ee
            ON ee.PK_estado_expediente =
                b.FK_estado_expediente
        WHERE b.PK_brigadista = ?
        LIMIT 1
        FOR UPDATE
    ";

    $stmtVersionAnterior = mysqli_prepare(
        $conBrigadistas,
        $sqlVersionAnterior
    );

    if (!$stmtVersionAnterior) {
        throw new RuntimeException(
            'No fue posible preparar la consulta de la versión anterior.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtVersionAnterior,
        'i',
        $idVersionAnterior
    );

    if (!mysqli_stmt_execute($stmtVersionAnterior)) {
        mysqli_stmt_close(
            $stmtVersionAnterior
        );

        throw new RuntimeException(
            'No fue posible bloquear la versión anterior.'
        );
    }

    $resultadoVersionAnterior =
        mysqli_stmt_get_result(
            $stmtVersionAnterior
        );

    $versionAnterior = mysqli_fetch_assoc(
        $resultadoVersionAnterior
    );

    mysqli_stmt_close(
        $stmtVersionAnterior
    );

    if (!$versionAnterior) {
        throw new DomainException(
            'La versión anterior del expediente no existe.'
        );
    }

    if (
        trim(
            (string) $versionAnterior['FK_persona']
        ) !== $referenciaPersona
    ) {
        throw new DomainException(
            'La versión anterior no pertenece al mismo colaborador.'
        );
    }

    $estadoVersionAnterior = strtoupper(
        trim(
            (string) $versionAnterior['estado_expediente']
        )
    );

    if ($estadoVersionAnterior !== 'REEMPLAZADO') {
        throw new DomainException(
            'La versión anterior no está en estado REEMPLAZADO.'
        );
    }

    if (
        (int) $versionAnterior['es_version_actual'] !== 0
    ) {
        throw new DomainException(
            'La versión anterior tiene un estado de vigencia inconsistente.'
        );
    }

    $numeroVersionAnterior = (int) (
        $versionAnterior['numero_version']
    );

    $sqlEstados = "
        SELECT
            PK_estado_expediente,
            nombre_estado
        FROM cat_estado_expediente
        WHERE nombre_estado IN (
            'ANULADO',
            'CERRADO'
        )
    ";

    $resultadoEstados = mysqli_query(
        $conBrigadistas,
        $sqlEstados
    );

    if (!$resultadoEstados) {
        throw new RuntimeException(
            'No fue posible consultar los estados requeridos.'
        );
    }

    $idEstadoAnulado = 0;
    $idEstadoCerrado = 0;

    while (
        $filaEstado = mysqli_fetch_assoc(
            $resultadoEstados
        )
    ) {
        $nombreEstado = strtoupper(
            trim(
                (string) $filaEstado['nombre_estado']
            )
        );

        if ($nombreEstado === 'ANULADO') {
            $idEstadoAnulado = (int) (
                $filaEstado['PK_estado_expediente']
            );
        }

        if ($nombreEstado === 'CERRADO') {
            $idEstadoCerrado = (int) (
                $filaEstado['PK_estado_expediente']
            );
        }
    }

    mysqli_free_result(
        $resultadoEstados
    );

    if (
        $idEstadoAnulado <= 0 ||
        $idEstadoCerrado <= 0
    ) {
        throw new RuntimeException(
            'No se encontraron los estados requeridos.'
        );
    }

    $sqlAnularVersion = "
        UPDATE hse_brigadista
        SET
            FK_estado_expediente = ?,
            es_version_actual = 0,
            usuario_actualizacion = ?,
            fc_actualizacion = NOW()
        WHERE PK_brigadista = ?
          AND es_version_actual = 1
    ";

    $stmtAnularVersion = mysqli_prepare(
        $conBrigadistas,
        $sqlAnularVersion
    );

    if (!$stmtAnularVersion) {
        throw new RuntimeException(
            'No fue posible preparar la anulación.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtAnularVersion,
        'isi',
        $idEstadoAnulado,
        $usuarioSesion,
        $idBrigadistaAnular
    );

    if (!mysqli_stmt_execute($stmtAnularVersion)) {
        mysqli_stmt_close(
            $stmtAnularVersion
        );

        throw new RuntimeException(
            'No fue posible anular temporalmente el expediente.'
        );
    }

    if (
        mysqli_stmt_affected_rows(
            $stmtAnularVersion
        ) !== 1
    ) {
        mysqli_stmt_close(
            $stmtAnularVersion
        );

        throw new DomainException(
            'El expediente cambió y no puede anularse.'
        );
    }

    mysqli_stmt_close(
        $stmtAnularVersion
    );

    $sqlRestaurarAnterior = "
        UPDATE hse_brigadista
        SET
            FK_estado_expediente = ?,
            es_version_actual = 1,
            usuario_actualizacion = ?,
            fc_actualizacion = NOW()
        WHERE PK_brigadista = ?
          AND es_version_actual = 0
    ";

    $stmtRestaurarAnterior = mysqli_prepare(
        $conBrigadistas,
        $sqlRestaurarAnterior
    );

    if (!$stmtRestaurarAnterior) {
        throw new RuntimeException(
            'No fue posible preparar la restauración de la versión anterior.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtRestaurarAnterior,
        'isi',
        $idEstadoCerrado,
        $usuarioSesion,
        $idVersionAnterior
    );

    if (!mysqli_stmt_execute($stmtRestaurarAnterior)) {
        mysqli_stmt_close(
            $stmtRestaurarAnterior
        );

        throw new RuntimeException(
            'No fue posible restaurar temporalmente la versión anterior.'
        );
    }

    if (
        mysqli_stmt_affected_rows(
            $stmtRestaurarAnterior
        ) !== 1
    ) {
        mysqli_stmt_close(
            $stmtRestaurarAnterior
        );

        throw new RuntimeException(
            'No fue posible comprobar la restauración de la versión anterior.'
        );
    }

    mysqli_stmt_close(
        $stmtRestaurarAnterior
    );

    $sqlAcciones = "
        SELECT
            PK_accion_auditoria,
            codigo_accion
        FROM cat_accion_auditoria
        WHERE codigo_accion IN (
            'ANULACION',
            'REEMPLAZO'
        )
    ";

    $resultadoAcciones = mysqli_query(
        $conBrigadistas,
        $sqlAcciones
    );

    if (!$resultadoAcciones) {
        throw new RuntimeException(
            'No fue posible consultar las acciones de auditoría.'
        );
    }

    $idAccionAnulacion = 0;
    $idAccionRestauracion = 0;

    while (
        $filaAccion = mysqli_fetch_assoc(
            $resultadoAcciones
        )
    ) {
        $codigoAccion = strtoupper(
            trim(
                (string) $filaAccion['codigo_accion']
            )
        );

        if ($codigoAccion === 'ANULACION') {
            $idAccionAnulacion = (int) (
                $filaAccion['PK_accion_auditoria']
            );
        }

        if ($codigoAccion === 'REEMPLAZO') {
            $idAccionRestauracion = (int) (
                $filaAccion['PK_accion_auditoria']
            );
        }
    }

    mysqli_free_result(
        $resultadoAcciones
    );

    if (
        $idAccionAnulacion <= 0 ||
        $idAccionRestauracion <= 0
    ) {
        throw new RuntimeException(
            'No se encontraron las acciones de auditoría requeridas.'
        );
    }

    $codigoEvento = generarUuidV4();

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
            ?,
            ?,
            ?,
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

    $campoAnulacion = 'FK_estado_expediente';
    $valorAnteriorAnulacion = 'BORRADOR';
    $valorNuevoAnulacion = 'ANULADO';

    $detalleAnulacion =
        'Anulación de la versión ' .
        $numeroVersionAnular .
        '. Motivo: ' .
        $motivoAnulacion;

    mysqli_stmt_bind_param(
        $stmtAuditoria,
        'iissssss',
        $idBrigadistaAnular,
        $idAccionAnulacion,
        $codigoEvento,
        $campoAnulacion,
        $valorAnteriorAnulacion,
        $valorNuevoAnulacion,
        $usuarioSesion,
        $detalleAnulacion
    );

    if (!mysqli_stmt_execute($stmtAuditoria)) {
        mysqli_stmt_close(
            $stmtAuditoria
        );

        throw new RuntimeException(
            'No fue posible registrar la auditoría de anulación.'
        );
    }

    $campoRestauracion = 'es_version_actual';
    $valorAnteriorRestauracion = '0';
    $valorNuevoRestauracion = '1';

    $detalleRestauracion =
        'La versión ' .
        $numeroVersionAnterior .
        ' fue restaurada como versión actual después de anular la versión ' .
        $numeroVersionAnular .
        '.';

    mysqli_stmt_bind_param(
        $stmtAuditoria,
        'iissssss',
        $idVersionAnterior,
        $idAccionRestauracion,
        $codigoEvento,
        $campoRestauracion,
        $valorAnteriorRestauracion,
        $valorNuevoRestauracion,
        $usuarioSesion,
        $detalleRestauracion
    );

    if (!mysqli_stmt_execute($stmtAuditoria)) {
        mysqli_stmt_close(
            $stmtAuditoria
        );

        throw new RuntimeException(
            'No fue posible registrar la restauración de la versión anterior.'
        );
    }

    mysqli_stmt_close(
        $stmtAuditoria
    );

    if ($modoPrueba) {
        mysqli_rollback(
            $conBrigadistas
        );

        cerrarConexion(
            $conBrigadistas
        );

        responderJson(
            false,
            'La anulación fue probada correctamente. No se realizaron cambios.',
            array(
                'modo_prueba' => true,
                'id_version_anulada' =>
                (int) $idBrigadistaAnular,
                'numero_version_anulada' =>
                $numeroVersionAnular,
                'estado_version_anulada' =>
                'ANULADO',
                'id_version_restaurada' =>
                $idVersionAnterior,
                'numero_version_restaurada' =>
                $numeroVersionAnterior,
                'estado_version_restaurada' =>
                'CERRADO',
                'codigo_evento' =>
                $codigoEvento,
                'auditoria_anulacion' => true,
                'auditoria_restauracion' => true,
                'rollback' => true
            ),
            200
        );
    }

    if (!mysqli_commit($conBrigadistas)) {
        throw new RuntimeException(
            'No fue posible confirmar la anulación del expediente.'
        );
    }

    cerrarConexion(
        $conBrigadistas
    );

    responderJson(
        false,
        'La versión ' .
            $numeroVersionAnular .
            ' fue anulada y la versión ' .
            $numeroVersionAnterior .
            ' fue restaurada correctamente.',
        array(
            'modo_prueba' => false,
            'id_version_anulada' =>
            (int) $idBrigadistaAnular,
            'numero_version_anulada' =>
            $numeroVersionAnular,
            'estado_version_anulada' =>
            'ANULADO',
            'id_version_restaurada' =>
            $idVersionAnterior,
            'numero_version_restaurada' =>
            $numeroVersionAnterior,
            'estado_version_restaurada' =>
            'CERRADO',
            'codigo_evento' =>
            $codigoEvento,
            'auditoria_anulacion' => true,
            'auditoria_restauracion' => true
        ),
        200
    );
} catch (DomainException $e) {
    mysqli_rollback(
        $conBrigadistas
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

    error_log(
        'Error al anular expediente de Brigadistas: ' .
            $e->getMessage()
    );

    cerrarConexion(
        $conBrigadistas
    );

    responderJson(
        true,
        'No fue posible probar la anulación del expediente.',
        array(),
        500
    );
}
