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

$idBrigadista = filter_var(
    $datos['id_brigadista'] ?? null,
    FILTER_VALIDATE_INT
);

$estadoSolicitado = strtoupper(
    trim(
        (string) (
            $datos['estado_operativo'] ?? ''
        )
    )
);

$motivo = trim(
    (string) (
        $datos['motivo'] ?? ''
    )
);

$modoPrueba = (
    isset($datos['modo_prueba']) &&
    (int) $datos['modo_prueba'] === 1
);

if (
    $idBrigadista === false ||
    $idBrigadista === null ||
    $idBrigadista <= 0
) {
    responderJson(
        true,
        'El expediente de referencia no es válido.',
        array(),
        400
    );
}

if (
    !in_array(
        $estadoSolicitado,
        array(
            'ACTIVO',
            'PASIVO'
        ),
        true
    )
) {
    responderJson(
        true,
        'El estado operativo solicitado no es válido.',
        array(),
        400
    );
}

if (
    $motivo === '' ||
    mb_strlen($motivo) < 10 ||
    mb_strlen($motivo) > 500
) {
    responderJson(
        true,
        'Ingrese un motivo de entre 10 y 500 caracteres.',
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
    /*
     * El expediente de referencia debe ser la
     * versión actual de la persona.
     */
    $sqlExpediente = "
        SELECT
            b.PK_brigadista,
            b.FK_persona,
            b.numero_version,
            b.es_version_actual,
            ee.nombre_estado AS estado_expediente,
            ep.estado AS estado_participacion
        FROM hse_brigadista AS b
        INNER JOIN cat_estado_expediente AS ee
            ON ee.PK_estado_expediente =
                b.FK_estado_expediente
        LEFT JOIN hse_validacion_hse AS vh
            ON vh.FK_brigadista =
                b.PK_brigadista
        LEFT JOIN cat_estado_participacion AS ep
            ON ep.PK_estado_part =
                vh.FK_estado_participacion
        WHERE b.PK_brigadista = ?
        LIMIT 1
        FOR UPDATE
    ";

    $stmtExpediente = mysqli_prepare(
        $conBrigadistas,
        $sqlExpediente
    );

    if (!$stmtExpediente) {
        throw new RuntimeException(
            'No fue posible preparar la consulta del expediente.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtExpediente,
        'i',
        $idBrigadista
    );

    if (!mysqli_stmt_execute($stmtExpediente)) {
        mysqli_stmt_close(
            $stmtExpediente
        );

        throw new RuntimeException(
            'No fue posible bloquear el expediente.'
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
        throw new DomainException(
            'El expediente solicitado no existe.'
        );
    }

    if (
        (int) $expediente['es_version_actual'] !== 1
    ) {
        throw new DomainException(
            'El expediente seleccionado no es la versión actual.'
        );
    }

    $estadoExpediente = strtoupper(
        trim(
            (string) $expediente['estado_expediente']
        )
    );

    $estadoParticipacion = strtoupper(
        trim(
            (string) (
                $expediente['estado_participacion'] ?? ''
            )
        )
    );

    if (
        $estadoExpediente !== 'CERRADO' ||
        $estadoParticipacion !== 'APROBADO'
    ) {
        throw new DomainException(
            'Solo un expediente actual CERRADO y Aprobado puede gestionar el estado operativo.'
        );
    }

    $referenciaPersona = trim(
        (string) $expediente['FK_persona']
    );

    if ($referenciaPersona === '') {
        throw new DomainException(
            'El expediente no tiene una referencia de persona válida.'
        );
    }

    /*
     * Bloquear el estado operativo actual.
     */
    $sqlEstadoActual = "
        SELECT
            ho.PK_estado_operativo_historial,
            ho.FK_estado_operativo,
            eo.codigo_estado
        FROM hse_estado_operativo_brigadista AS ho
        INNER JOIN cat_estado_operativo_brigadista AS eo
            ON eo.PK_estado_operativo =
                ho.FK_estado_operativo
        WHERE ho.FK_persona = ?
          AND ho.es_actual = 1
        LIMIT 1
        FOR UPDATE
    ";

    $stmtEstadoActual = mysqli_prepare(
        $conBrigadistas,
        $sqlEstadoActual
    );

    if (!$stmtEstadoActual) {
        throw new RuntimeException(
            'No fue posible preparar el estado operativo actual.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtEstadoActual,
        's',
        $referenciaPersona
    );

    if (!mysqli_stmt_execute($stmtEstadoActual)) {
        mysqli_stmt_close(
            $stmtEstadoActual
        );

        throw new RuntimeException(
            'No fue posible consultar el estado operativo actual.'
        );
    }

    $resultadoEstadoActual =
        mysqli_stmt_get_result(
            $stmtEstadoActual
        );

    $estadoActual = mysqli_fetch_assoc(
        $resultadoEstadoActual
    );

    mysqli_stmt_close(
        $stmtEstadoActual
    );

    if (!$estadoActual) {
        throw new DomainException(
            'El brigadista no tiene un estado operativo actual.'
        );
    }

    $codigoEstadoActual = strtoupper(
        trim(
            (string) $estadoActual['codigo_estado']
        )
    );

    if (
        $codigoEstadoActual ===
        $estadoSolicitado
    ) {
        throw new DomainException(
            'El brigadista ya se encuentra en estado ' .
                $estadoSolicitado .
                '.'
        );
    }

    /*
     * Obtener el ID del estado solicitado.
     */
    $sqlEstadoSolicitado = "
        SELECT
            PK_estado_operativo
        FROM cat_estado_operativo_brigadista
        WHERE codigo_estado = ?
          AND estado = 1
        LIMIT 1
    ";

    $stmtEstadoSolicitado = mysqli_prepare(
        $conBrigadistas,
        $sqlEstadoSolicitado
    );

    if (!$stmtEstadoSolicitado) {
        throw new RuntimeException(
            'No fue posible preparar el nuevo estado operativo.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtEstadoSolicitado,
        's',
        $estadoSolicitado
    );

    if (!mysqli_stmt_execute($stmtEstadoSolicitado)) {
        mysqli_stmt_close(
            $stmtEstadoSolicitado
        );

        throw new RuntimeException(
            'No fue posible consultar el nuevo estado operativo.'
        );
    }

    $resultadoEstadoSolicitado =
        mysqli_stmt_get_result(
            $stmtEstadoSolicitado
        );

    $nuevoEstado = mysqli_fetch_assoc(
        $resultadoEstadoSolicitado
    );

    mysqli_stmt_close(
        $stmtEstadoSolicitado
    );

    if (!$nuevoEstado) {
        throw new RuntimeException(
            'No se encontró el estado operativo solicitado.'
        );
    }

    $idNuevoEstado = (int) (
        $nuevoEstado['PK_estado_operativo']
    );

    /*
     * Cerrar el estado operativo anterior.
     */
    $sqlCerrarEstadoActual = "
        UPDATE hse_estado_operativo_brigadista
        SET
            es_actual = 0,
            fc_fin = NOW()
        WHERE PK_estado_operativo_historial = ?
          AND es_actual = 1
    ";

    $stmtCerrarEstadoActual = mysqli_prepare(
        $conBrigadistas,
        $sqlCerrarEstadoActual
    );

    if (!$stmtCerrarEstadoActual) {
        throw new RuntimeException(
            'No fue posible preparar el cierre del estado actual.'
        );
    }

    $idHistorialActual = (int) (
        $estadoActual['PK_estado_operativo_historial']
    );

    mysqli_stmt_bind_param(
        $stmtCerrarEstadoActual,
        'i',
        $idHistorialActual
    );

    if (!mysqli_stmt_execute($stmtCerrarEstadoActual)) {
        mysqli_stmt_close(
            $stmtCerrarEstadoActual
        );

        throw new RuntimeException(
            'No fue posible cerrar el estado operativo actual.'
        );
    }

    if (
        mysqli_stmt_affected_rows(
            $stmtCerrarEstadoActual
        ) !== 1
    ) {
        mysqli_stmt_close(
            $stmtCerrarEstadoActual
        );

        throw new DomainException(
            'El estado operativo cambió y debe volver a intentarlo.'
        );
    }

    mysqli_stmt_close(
        $stmtCerrarEstadoActual
    );

    /*
     * Crear el nuevo estado operativo.
     */
    $sqlCrearEstado = "
        INSERT INTO hse_estado_operativo_brigadista (
            FK_persona,
            FK_estado_operativo,
            FK_brigadista_referencia,
            motivo,
            usuario_accion,
            es_actual
        ) VALUES (
            ?,
            ?,
            ?,
            ?,
            ?,
            1
        )
    ";

    $stmtCrearEstado = mysqli_prepare(
        $conBrigadistas,
        $sqlCrearEstado
    );

    if (!$stmtCrearEstado) {
        throw new RuntimeException(
            'No fue posible preparar el nuevo estado operativo.'
        );
    }

    mysqli_stmt_bind_param(
        $stmtCrearEstado,
        'siiss',
        $referenciaPersona,
        $idNuevoEstado,
        $idBrigadista,
        $motivo,
        $usuarioSesion
    );

    if (!mysqli_stmt_execute($stmtCrearEstado)) {
        mysqli_stmt_close(
            $stmtCrearEstado
        );

        throw new RuntimeException(
            'No fue posible registrar el nuevo estado operativo.'
        );
    }

    $idEstadoTemporal = (int) mysqli_insert_id(
        $conBrigadistas
    );

    mysqli_stmt_close(
        $stmtCrearEstado
    );

    if ($idEstadoTemporal <= 0) {
        throw new RuntimeException(
            'No fue posible obtener el nuevo estado operativo.'
        );
    }

    if ($modoPrueba) {
        mysqli_rollback(
            $conBrigadistas
        );

        cerrarConexion(
            $conBrigadistas
        );

        responderJson(
            false,
            'El cambio de estado operativo fue probado correctamente. No se realizaron cambios.',
            array(
                'modo_prueba' => true,
                'id_brigadista' =>
                (int) $idBrigadista,
                'numero_version' => (int) (
                    $expediente['numero_version']
                ),
                'estado_anterior' =>
                $codigoEstadoActual,
                'estado_solicitado' =>
                $estadoSolicitado,
                'id_temporal_estado' =>
                $idEstadoTemporal,
                'estado_anterior_cerrado' => true,
                'nuevo_estado_creado' => true,
                'rollback' => true
            ),
            200
        );
    }

    if (!mysqli_commit($conBrigadistas)) {
        throw new RuntimeException(
            'No fue posible confirmar el cambio de estado operativo.'
        );
    }

    cerrarConexion(
        $conBrigadistas
    );

    responderJson(
        false,
        'El brigadista cambió de ' .
            $codigoEstadoActual .
            ' a ' .
            $estadoSolicitado .
            ' correctamente.',
        array(
            'modo_prueba' => false,
            'id_brigadista' =>
            (int) $idBrigadista,
            'numero_version' => (int) (
                $expediente['numero_version']
            ),
            'estado_anterior' =>
            $codigoEstadoActual,
            'estado_actual' =>
            $estadoSolicitado,
            'id_estado_operativo' =>
            $idEstadoTemporal,
            'motivo' =>
            $motivo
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
        'Error al cambiar estado operativo: ' .
            $e->getMessage()
    );

    cerrarConexion(
        $conBrigadistas
    );

    responderJson(
        true,
        'No fue posible completar el cambio de estado operativo.',
        array(),
        500
    );
}
