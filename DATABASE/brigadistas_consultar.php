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

$rolSesion = (int) (
    $_SESSION['user']['rol'] ?? 0
);

if (
    $rolSesion < 1 ||
    $rolSesion > 7
) {
    responderJson(
        true,
        'No tiene permisos para consultar este expediente.',
        array(),
        403
    );
}

if (
    !isset($_SERVER['REQUEST_METHOD']) ||
    $_SERVER['REQUEST_METHOD'] !== 'GET'
) {
    responderJson(
        true,
        'Método de solicitud no permitido.',
        array(),
        405
    );
}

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
    responderJson(
        true,
        'El identificador del expediente no es válido.',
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
    mysqli_close($conBrigadistas);

    responderJson(
        true,
        'No fue posible preparar la consulta.',
        array(),
        500
    );
}

$sqlExpediente = "
    SELECT
        b.PK_brigadista,
        b.FK_persona,
        b.numero_version,
        b.FK_estado_expediente,
        b.FK_brigadista_anterior,
        ee.nombre_estado AS estado_expediente,
        b.es_version_actual,
        b.nombres_completos,
        b.identificacion,
        b.FK_area_trabajo,
        b.area_trabajo,
        b.cargo_actual,
        DATE_FORMAT(
            b.fecha_ingreso_brigada,
            '%Y-%m-%d'
        ) AS fecha_ingreso_brigada,
        b.antiguedad_empresa,
        b.telefono_contacto,
        b.FK_grupo_sanguineo,
        gs.tipo_sangre AS grupo_sanguineo,
        b.tiene_experiencia,
        b.exp_organizacion,
        b.exp_areas_otra,
        b.FK_rol_brigada,
        rb.nombre_rol,
        b.lider_ha_liderado,
        b.form_recibida_otra,
        b.acepta_proteccion_datos,
        b.acepta_declaracion,
        CASE
            WHEN b.firma_trabajador IS NULL
                OR TRIM(b.firma_trabajador) = ''
            THEN 0
            ELSE 1
        END AS tiene_firma_trabajador,
        v.FK_estado_participacion,
        ep.estado AS estado_participacion,
        v.responsable_hse,
        v.observacion_hse,
        CASE
            WHEN v.firma_hse IS NULL
                OR TRIM(v.firma_hse) = ''
            THEN 0
            ELSE 1
        END AS tiene_firma_hse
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
    LEFT JOIN hse_validacion_hse AS v
        ON v.FK_brigadista =
            b.PK_brigadista
    LEFT JOIN cat_estado_participacion AS ep
        ON ep.PK_estado_part =
            v.FK_estado_participacion
    WHERE b.PK_brigadista = ?
    LIMIT 1
";

$stmtExpediente = mysqli_prepare(
    $conBrigadistas,
    $sqlExpediente
);

if (!$stmtExpediente) {
    error_log(
        'Error al preparar consulta de expediente: ' .
            mysqli_error($conBrigadistas)
    );

    mysqli_close($conBrigadistas);

    responderJson(
        true,
        'No fue posible consultar el expediente.',
        array(),
        500
    );
}

mysqli_stmt_bind_param(
    $stmtExpediente,
    'i',
    $idBrigadista
);

if (!mysqli_stmt_execute($stmtExpediente)) {
    error_log(
        'Error al consultar expediente: ' .
            mysqli_stmt_error($stmtExpediente)
    );

    mysqli_stmt_close($stmtExpediente);
    mysqli_close($conBrigadistas);

    responderJson(
        true,
        'No fue posible consultar el expediente.',
        array(),
        500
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
    mysqli_close($conBrigadistas);

    responderJson(
        true,
        'El expediente solicitado no existe.',
        array(),
        404
    );
}

$sqlContacto = "
    SELECT
        nombre_contacto,
        parentesco,
        telefono_emergencia
    FROM hse_contacto_emergencia
    WHERE FK_brigadista = ?
    LIMIT 1
";

$stmtContacto = mysqli_prepare(
    $conBrigadistas,
    $sqlContacto
);

if (!$stmtContacto) {
    mysqli_close($conBrigadistas);

    responderJson(
        true,
        'No fue posible consultar el contacto de emergencia.',
        array(),
        500
    );
}

mysqli_stmt_bind_param(
    $stmtContacto,
    'i',
    $idBrigadista
);

mysqli_stmt_execute($stmtContacto);

$resultadoContacto =
    mysqli_stmt_get_result(
        $stmtContacto
    );

$contacto = mysqli_fetch_assoc(
    $resultadoContacto
);

mysqli_stmt_close(
    $stmtContacto
);

if (!$contacto) {
    mysqli_close($conBrigadistas);

    responderJson(
        true,
        'El expediente no tiene contacto de emergencia.',
        array(),
        409
    );
}

$sqlExperiencia = "
    SELECT
        FK_area_exp
    FROM hse_brigadista_experiencia
    WHERE FK_brigadista = ?
    ORDER BY FK_area_exp
";

$stmtExperiencia = mysqli_prepare(
    $conBrigadistas,
    $sqlExperiencia
);

if (!$stmtExperiencia) {
    mysqli_close($conBrigadistas);

    responderJson(
        true,
        'No fue posible consultar la experiencia.',
        array(),
        500
    );
}

mysqli_stmt_bind_param(
    $stmtExperiencia,
    'i',
    $idBrigadista
);

mysqli_stmt_execute($stmtExperiencia);

$resultadoExperiencia =
    mysqli_stmt_get_result(
        $stmtExperiencia
    );

$areasExperiencia = array();

while (
    $filaExperiencia = mysqli_fetch_assoc(
        $resultadoExperiencia
    )
) {
    $areasExperiencia[] = (int) (
        $filaExperiencia['FK_area_exp']
    );
}

mysqli_stmt_close(
    $stmtExperiencia
);

$sqlFormacion = "
    SELECT
        FK_tipo_form
    FROM hse_brigadista_formacion
    WHERE FK_brigadista = ?
    ORDER BY FK_tipo_form
";

$stmtFormacion = mysqli_prepare(
    $conBrigadistas,
    $sqlFormacion
);

if (!$stmtFormacion) {
    mysqli_close($conBrigadistas);

    responderJson(
        true,
        'No fue posible consultar la formación.',
        array(),
        500
    );
}

mysqli_stmt_bind_param(
    $stmtFormacion,
    'i',
    $idBrigadista
);

mysqli_stmt_execute($stmtFormacion);

$resultadoFormacion =
    mysqli_stmt_get_result(
        $stmtFormacion
    );

$tiposFormacion = array();

while (
    $filaFormacion = mysqli_fetch_assoc(
        $resultadoFormacion
    )
) {
    $tiposFormacion[] = (int) (
        $filaFormacion['FK_tipo_form']
    );
}

mysqli_stmt_close(
    $stmtFormacion
);

$referenciaPersonaHistorial = trim(
    (string) $expediente['FK_persona']
);

$sqlHistorial = "
    SELECT
        b.PK_brigadista,
        b.numero_version,
        b.FK_brigadista_anterior,
        b.es_version_actual,
        ee.nombre_estado AS estado_expediente,
        ep.estado AS estado_participacion,
        DATE_FORMAT(
            b.fc_creacion,
            '%d/%m/%Y %H:%i'
        ) AS fecha_creacion,
        DATE_FORMAT(
            b.fc_actualizacion,
            '%d/%m/%Y %H:%i'
        ) AS fecha_actualizacion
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
    WHERE b.FK_persona = ?
    ORDER BY
        b.numero_version DESC,
        b.PK_brigadista DESC
";

$stmtHistorial = mysqli_prepare(
    $conBrigadistas,
    $sqlHistorial
);

if (!$stmtHistorial) {
    mysqli_close($conBrigadistas);

    responderJson(
        true,
        'No fue posible preparar el historial de versiones.',
        array(),
        500
    );
}

mysqli_stmt_bind_param(
    $stmtHistorial,
    's',
    $referenciaPersonaHistorial
);

if (!mysqli_stmt_execute($stmtHistorial)) {
    mysqli_stmt_close(
        $stmtHistorial
    );

    mysqli_close($conBrigadistas);

    responderJson(
        true,
        'No fue posible consultar el historial de versiones.',
        array(),
        500
    );
}

$resultadoHistorial =
    mysqli_stmt_get_result(
        $stmtHistorial
    );

$historialVersiones = array();

while (
    $filaHistorial = mysqli_fetch_assoc(
        $resultadoHistorial
    )
) {
    $historialVersiones[] = array(
        'id_brigadista' => (int) (
            $filaHistorial['PK_brigadista']
        ),
        'numero_version' => (int) (
            $filaHistorial['numero_version']
        ),
        'id_version_anterior' =>
        $filaHistorial['FK_brigadista_anterior'] !== null
            ? (int) $filaHistorial['FK_brigadista_anterior']
            : null,
        'es_version_actual' => (int) (
            $filaHistorial['es_version_actual']
        ),
        'estado_expediente' =>
        $filaHistorial['estado_expediente'],
        'estado_participacion' =>
        $filaHistorial['estado_participacion'] ?? 'Pendiente',
        'fecha_creacion' =>
        $filaHistorial['fecha_creacion'],
        'fecha_actualizacion' =>
        $filaHistorial['fecha_actualizacion']
    );
}

mysqli_stmt_close(
    $stmtHistorial
);

$sqlEstadoOperativoActual = "
    SELECT
        ho.PK_estado_operativo_historial,
        eo.codigo_estado,
        eo.nombre_estado,
        ho.motivo,
        ho.usuario_accion,
        DATE_FORMAT(
            ho.fc_inicio,
            '%d/%m/%Y %H:%i'
        ) AS fecha_inicio
    FROM hse_estado_operativo_brigadista AS ho
    INNER JOIN cat_estado_operativo_brigadista AS eo
        ON eo.PK_estado_operativo =
            ho.FK_estado_operativo
    WHERE ho.FK_persona = ?
      AND ho.es_actual = 1
    LIMIT 1
";

$stmtEstadoOperativoActual = mysqli_prepare(
    $conBrigadistas,
    $sqlEstadoOperativoActual
);

if (!$stmtEstadoOperativoActual) {
    mysqli_close(
        $conBrigadistas
    );

    responderJson(
        true,
        'No fue posible preparar el estado operativo.',
        array(),
        500
    );
}

mysqli_stmt_bind_param(
    $stmtEstadoOperativoActual,
    's',
    $referenciaPersonaHistorial
);

if (
    !mysqli_stmt_execute(
        $stmtEstadoOperativoActual
    )
) {
    mysqli_stmt_close(
        $stmtEstadoOperativoActual
    );

    mysqli_close(
        $conBrigadistas
    );

    responderJson(
        true,
        'No fue posible consultar el estado operativo.',
        array(),
        500
    );
}

$resultadoEstadoOperativoActual =
    mysqli_stmt_get_result(
        $stmtEstadoOperativoActual
    );

$filaEstadoOperativoActual =
    mysqli_fetch_assoc(
        $resultadoEstadoOperativoActual
    );

mysqli_stmt_close(
    $stmtEstadoOperativoActual
);

$estadoOperativoActual = null;

if ($filaEstadoOperativoActual) {
    $estadoOperativoActual = array(
        'id_historial' => (int) (
            $filaEstadoOperativoActual['PK_estado_operativo_historial']
        ),
        'codigo' =>
        $filaEstadoOperativoActual['codigo_estado'],
        'nombre' =>
        $filaEstadoOperativoActual['nombre_estado'],
        'motivo' =>
        $filaEstadoOperativoActual['motivo'],
        'usuario_accion' =>
        $filaEstadoOperativoActual['usuario_accion'],
        'fecha_inicio' =>
        $filaEstadoOperativoActual['fecha_inicio']
    );
}

$sqlHistorialOperativo = "
    SELECT
        ho.PK_estado_operativo_historial,
        eo.codigo_estado,
        eo.nombre_estado,
        ho.motivo,
        ho.usuario_accion,
        DATE_FORMAT(
            ho.fc_inicio,
            '%d/%m/%Y %H:%i'
        ) AS fecha_inicio,
        DATE_FORMAT(
            ho.fc_fin,
            '%d/%m/%Y %H:%i'
        ) AS fecha_fin,
        ho.es_actual
    FROM hse_estado_operativo_brigadista AS ho
    INNER JOIN cat_estado_operativo_brigadista AS eo
        ON eo.PK_estado_operativo =
            ho.FK_estado_operativo
    WHERE ho.FK_persona = ?
    ORDER BY
        ho.fc_inicio DESC,
        ho.PK_estado_operativo_historial DESC
";

$stmtHistorialOperativo = mysqli_prepare(
    $conBrigadistas,
    $sqlHistorialOperativo
);

if (!$stmtHistorialOperativo) {
    mysqli_close(
        $conBrigadistas
    );

    responderJson(
        true,
        'No fue posible preparar el historial operativo.',
        array(),
        500
    );
}

mysqli_stmt_bind_param(
    $stmtHistorialOperativo,
    's',
    $referenciaPersonaHistorial
);

if (
    !mysqli_stmt_execute(
        $stmtHistorialOperativo
    )
) {
    mysqli_stmt_close(
        $stmtHistorialOperativo
    );

    mysqli_close(
        $conBrigadistas
    );

    responderJson(
        true,
        'No fue posible consultar el historial operativo.',
        array(),
        500
    );
}

$resultadoHistorialOperativo =
    mysqli_stmt_get_result(
        $stmtHistorialOperativo
    );

$historialOperativo = array();

while (
    $filaOperativa = mysqli_fetch_assoc(
        $resultadoHistorialOperativo
    )
) {
    $historialOperativo[] = array(
        'id_historial' => (int) (
            $filaOperativa['PK_estado_operativo_historial']
        ),
        'codigo' =>
        $filaOperativa['codigo_estado'],
        'nombre' =>
        $filaOperativa['nombre_estado'],
        'motivo' =>
        $filaOperativa['motivo'],
        'usuario_accion' =>
        $filaOperativa['usuario_accion'],
        'fecha_inicio' =>
        $filaOperativa['fecha_inicio'],
        'fecha_fin' =>
        $filaOperativa['fecha_fin'],
        'es_actual' => (int) (
            $filaOperativa['es_actual']
        )
    );
}

mysqli_stmt_close(
    $stmtHistorialOperativo
);

mysqli_close(
    $conBrigadistas
);

$estadoExpediente = strtoupper(
    trim(
        (string) $expediente['estado_expediente']
    )
);

$esVersionActual = (int) (
    $expediente['es_version_actual']
);

$idEstadoParticipacion = (
    $expediente['FK_estado_participacion'] !== null
)
    ? (int) $expediente['FK_estado_participacion']
    : 3;

$editable = (
    $estadoExpediente === 'BORRADOR' &&
    $esVersionActual === 1
);

$puedeCrearVersion = (
    $estadoExpediente === 'CERRADO' &&
    $esVersionActual === 1
);

$puedeAnular = (
    $estadoExpediente === 'BORRADOR' &&
    $esVersionActual === 1 &&
    $expediente['FK_brigadista_anterior'] !== null
);

$puedeCambiarEstadoOperativo = (
    $estadoExpediente === 'CERRADO' &&
    $idEstadoParticipacion === 1 &&
    $esVersionActual === 1 &&
    $estadoOperativoActual !== null
);

$estadoParticipacion =
    $idEstadoParticipacion;

responderJson(
    false,
    'Expediente consultado correctamente.',
    array(
        'editable' => $editable,
        'puede_crear_version' =>
        $puedeCrearVersion,
        'puede_anular' =>
        $puedeAnular,
        'puede_cambiar_estado_operativo' =>
        $puedeCambiarEstadoOperativo,
        'estado_operativo' =>
        $estadoOperativoActual,
        'historial_operativo' =>
        $historialOperativo,
        'historial_versiones' =>
        $historialVersiones,
        'expediente' => array(
            'id_brigadista' => (int) (
                $expediente['PK_brigadista']
            ),
            'referencia_persona' =>
            $expediente['FK_persona'],
            'numero_version' => (int) (
                $expediente['numero_version']
            ),
            'estado_expediente' =>
            $expediente['estado_expediente'],
            'es_version_actual' =>
            $esVersionActual,
            'nombres_completos' =>
            $expediente['nombres_completos'],
            'identificacion' =>
            $expediente['identificacion'],
            'FK_area_trabajo' => (int) (
                $expediente['FK_area_trabajo']
            ),
            'area_trabajo' =>
            $expediente['area_trabajo'],
            'cargo_actual' =>
            $expediente['cargo_actual'],
            'fecha_ingreso_brigada' =>
            $expediente['fecha_ingreso_brigada'],
            'antiguedad_empresa' =>
            $expediente['antiguedad_empresa'],
            'telefono_contacto' =>
            $expediente['telefono_contacto'],
            'FK_grupo_sanguineo' => (int) (
                $expediente['FK_grupo_sanguineo']
            ),
            'tiene_experiencia' => (int) (
                $expediente['tiene_experiencia']
            ),
            'exp_organizacion' =>
            $expediente['exp_organizacion'],
            'exp_areas_otra' =>
            $expediente['exp_areas_otra'],
            'areas_experiencia' =>
            $areasExperiencia,
            'FK_rol_brigada' => (int) (
                $expediente['FK_rol_brigada']
            ),
            'lider_ha_liderado' =>
            $expediente['lider_ha_liderado']
                !== null
                ? (int) $expediente['lider_ha_liderado']
                : null,
            'form_recibida_otra' =>
            $expediente['form_recibida_otra'],
            'tipos_formacion' =>
            $tiposFormacion,
            'acepta_proteccion_datos' => (int) (
                $expediente['acepta_proteccion_datos']
            ),
            'acepta_declaracion' => (int) (
                $expediente['acepta_declaracion']
            ),
            'firma_trabajador_disponible' => (int) (
                $expediente['tiene_firma_trabajador']
            )
        ),
        'contacto_emergencia' => array(
            'nombre' =>
            $contacto['nombre_contacto'],
            'parentesco' =>
            $contacto['parentesco'],
            'telefono' =>
            $contacto['telefono_emergencia']
        ),
        'validacion_hse' => array(
            'FK_estado_participacion' =>
            $estadoParticipacion,
            'estado_participacion' =>
            $expediente['estado_participacion'] ?? 'Pendiente',
            'responsable_hse' =>
            $expediente['responsable_hse'] ?? '',
            'observacion_hse' =>
            $expediente['observacion_hse'],
            'firma_hse_disponible' => (int) (
                $expediente['tiene_firma_hse']
            )
        )
    )
);
