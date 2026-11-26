<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

if (
    !isset($_SESSION['user']) ||
    empty($_SESSION['user'])
) {
    http_response_code(401);

    echo json_encode(
        array(
            'err' => true,
            'mensaje' => 'La sesión no es válida.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    exit();
}

$rol = (int) ($_SESSION['user']['rol'] ?? 0);

if ($rol < 1 || $rol > 7) {
    http_response_code(403);

    echo json_encode(
        array(
            'err' => true,
            'mensaje' => 'No tiene permisos para esta operación.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    exit();
}

require_once('../CONFIG/sys.brigadistas.php');

if (
    !isset($conBrigadistas) ||
    !($conBrigadistas instanceof mysqli)
) {
    http_response_code(500);

    echo json_encode(
        array(
            'err' => true,
            'mensaje' => 'No fue posible establecer la conexión.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    exit();
}

mysqli_set_charset(
    $conBrigadistas,
    'utf8mb4'
);

$sql = "
    SELECT
        b.PK_brigadista AS id,
        b.identificacion,
        b.nombres_completos,
        b.area_trabajo,
        r.nombre_rol,
        b.numero_version,
        ee.nombre_estado AS estado_expediente,
        ep.estado AS estado_participacion,
        eo.codigo_estado AS estado_operativo,
        CASE
            WHEN ee.nombre_estado = 'CERRADO'
                AND ep.estado = 'Aprobado'
                AND ho.PK_estado_operativo_historial
                    IS NOT NULL
            THEN 1
            ELSE 0
        END AS puede_cambiar_estado_operativo,
        DATE_FORMAT(
            b.fc_creacion,
            '%d/%m/%Y'
        ) AS fecha_creacion
    FROM hse_brigadista AS b
    INNER JOIN cat_rol_brigada AS r
        ON r.PK_rol_brigada = b.FK_rol_brigada
    INNER JOIN cat_estado_expediente AS ee
        ON ee.PK_estado_expediente =
            b.FK_estado_expediente
    LEFT JOIN hse_validacion_hse AS vh
        ON vh.FK_brigadista = b.PK_brigadista
    LEFT JOIN cat_estado_participacion AS ep
        ON ep.PK_estado_part =
            vh.FK_estado_participacion
    LEFT JOIN hse_estado_operativo_brigadista AS ho
        ON ho.FK_persona = b.FK_persona
        AND ho.es_actual = 1
    LEFT JOIN cat_estado_operativo_brigadista AS eo
    ON eo.PK_estado_operativo =
        ho.FK_estado_operativo
WHERE b.es_version_actual = 1
    ORDER BY
        b.fc_creacion DESC,
        b.PK_brigadista DESC
";

$resultado = mysqli_query(
    $conBrigadistas,
    $sql
);

if (!$resultado) {
    error_log(
        'Error al listar brigadistas: ' .
            mysqli_error($conBrigadistas)
    );

    http_response_code(500);

    echo json_encode(
        array(
            'err' => true,
            'mensaje' => 'No fue posible consultar los expedientes.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    mysqli_close($conBrigadistas);
    exit();
}

$registros = array();

while ($fila = mysqli_fetch_assoc($resultado)) {
    $registros[] = array(
        'id' => (int) $fila['id'],
        'identificacion' => $fila['identificacion'],
        'nombres_completos' => $fila['nombres_completos'],
        'area_trabajo' => $fila['area_trabajo'],
        'nombre_rol' => $fila['nombre_rol'],
        'numero_version' => (int) $fila['numero_version'],
        'estado_expediente' =>
        $fila['estado_expediente'],
        'estado_participacion' =>
        $fila['estado_participacion']
            ?? 'Pendiente',
        'estado_operativo' =>
        $fila['estado_operativo']
            ?? null,
        'puede_cambiar_estado_operativo' =>
        (int) (
            $fila['puede_cambiar_estado_operativo'] ?? 0
        ) === 1,
        'fecha_creacion' =>
        $fila['fecha_creacion']
    );
}

mysqli_free_result($resultado);

$sqlResumen = "
    SELECT
        COUNT(*) AS total,
        SUM(
            CASE
                WHEN ep.estado = 'Pendiente'
                    OR ep.estado IS NULL
                THEN 1
                ELSE 0
            END
        ) AS pendientes,
        SUM(
            CASE
                WHEN ep.estado = 'Aprobado'
                THEN 1
                ELSE 0
            END
        ) AS aprobados,
        SUM(
            CASE
                WHEN ep.estado = 'No aprobado'
                THEN 1
                ELSE 0
            END
        ) AS no_aprobados
    FROM hse_brigadista AS b
    LEFT JOIN hse_validacion_hse AS vh
        ON vh.FK_brigadista = b.PK_brigadista
    LEFT JOIN cat_estado_participacion AS ep
        ON ep.PK_estado_part =
            vh.FK_estado_participacion
    WHERE b.es_version_actual = 1
";

$resultadoResumen = mysqli_query(
    $conBrigadistas,
    $sqlResumen
);

if (!$resultadoResumen) {
    error_log(
        'Error al generar resumen de brigadistas: ' .
            mysqli_error($conBrigadistas)
    );

    http_response_code(500);

    echo json_encode(
        array(
            'err' => true,
            'mensaje' => 'No fue posible generar el resumen.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    mysqli_close($conBrigadistas);
    exit();
}

$filaResumen = mysqli_fetch_assoc(
    $resultadoResumen
);

$resumen = array(
    'total' => (int) ($filaResumen['total'] ?? 0),
    'pendientes' =>
    (int) ($filaResumen['pendientes'] ?? 0),
    'aprobados' =>
    (int) ($filaResumen['aprobados'] ?? 0),
    'no_aprobados' =>
    (int) ($filaResumen['no_aprobados'] ?? 0)
);

mysqli_free_result($resultadoResumen);
mysqli_close($conBrigadistas);

echo json_encode(
    array(
        'err' => false,
        'registros' => $registros,
        'resumen' => $resumen
    ),
    JSON_UNESCAPED_UNICODE
);
