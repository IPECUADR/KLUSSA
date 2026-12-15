<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

/*
 * Validar sesión.
 */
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

/*
 * Validar rol existente en KLUSSA.
 */
$rol = (int) ($_SESSION['user']['rol'] ?? 0);

$rolesPermitidos = array(
    1,
    2,
    3,
    4,
    5,
    6,
    7
);

if (!in_array($rol, $rolesPermitidos, true)) {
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

$respuesta = array(
    'err' => false,
    'areas' => array(),
    'estados_expediente' => array(),
    'estados_participacion' => array(),
    'grupos_sanguineos' => array(),
    'roles_brigada' => array(),
    'areas_experiencia' => array(),
    'tipos_formacion' => array()
);

/*
 * Áreas de trabajo activas.
 */
$sqlAreas = "
    SELECT
        PK_area_trabajo AS id,
        nombre_area AS nombre
    FROM cat_area_trabajo
    WHERE estado = 1
    ORDER BY nombre_area ASC
";

$resultadoAreas = mysqli_query(
    $conBrigadistas,
    $sqlAreas
);

if (!$resultadoAreas) {
    error_log(
        'Error al consultar áreas de Brigadistas: ' .
        mysqli_error($conBrigadistas)
    );

    http_response_code(500);

    echo json_encode(
        array(
            'err' => true,
            'mensaje' => 'No fue posible cargar los catálogos.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    mysqli_close($conBrigadistas);
    exit();
}

while (
    $filaArea = mysqli_fetch_assoc($resultadoAreas)
) {
    $respuesta['areas'][] = array(
        'id' => (int) $filaArea['id'],
        'nombre' => $filaArea['nombre']
    );
}

mysqli_free_result($resultadoAreas);

/*
 * Estados activos del expediente.
 */
$sqlEstadosExpediente = "
    SELECT
        PK_estado_expediente AS id,
        nombre_estado AS nombre
    FROM cat_estado_expediente
    WHERE estado = 1
    ORDER BY PK_estado_expediente ASC
";

$resultadoEstadosExpediente = mysqli_query(
    $conBrigadistas,
    $sqlEstadosExpediente
);

if (!$resultadoEstadosExpediente) {
    error_log(
        'Error al consultar estados de expediente: ' .
        mysqli_error($conBrigadistas)
    );

    http_response_code(500);

    echo json_encode(
        array(
            'err' => true,
            'mensaje' => 'No fue posible cargar los catálogos.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    mysqli_close($conBrigadistas);
    exit();
}

while (
    $filaEstado = mysqli_fetch_assoc(
        $resultadoEstadosExpediente
    )
) {
    $respuesta['estados_expediente'][] = array(
        'id' => (int) $filaEstado['id'],
        'nombre' => $filaEstado['nombre']
    );
}

mysqli_free_result(
    $resultadoEstadosExpediente
);

/*
 * Estados de participación.
 */
$sqlEstadosParticipacion = "
    SELECT
        PK_estado_part AS id,
        estado AS nombre
    FROM cat_estado_participacion
    ORDER BY PK_estado_part ASC
";

$resultadoEstadosParticipacion = mysqli_query(
    $conBrigadistas,
    $sqlEstadosParticipacion
);

if (!$resultadoEstadosParticipacion) {
    error_log(
        'Error al consultar estados de participación: ' .
        mysqli_error($conBrigadistas)
    );

    http_response_code(500);

    echo json_encode(
        array(
            'err' => true,
            'mensaje' => 'No fue posible cargar los catálogos.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    mysqli_close($conBrigadistas);
    exit();
}

while (
    $filaParticipacion = mysqli_fetch_assoc(
        $resultadoEstadosParticipacion
    )
) {
    $respuesta['estados_participacion'][] = array(
        'id' => (int) $filaParticipacion['id'],
        'nombre' => $filaParticipacion['nombre']
    );
}

mysqli_free_result(
    $resultadoEstadosParticipacion
);

/*
 * Grupos sanguíneos.
 */
$sqlGruposSanguineos = "
    SELECT
        PK_grupo_sang AS id,
        tipo_sangre AS nombre
    FROM cat_grupo_sanguineo
    ORDER BY PK_grupo_sang ASC
";

$resultadoGruposSanguineos = mysqli_query(
    $conBrigadistas,
    $sqlGruposSanguineos
);

if (!$resultadoGruposSanguineos) {
    error_log(
        'Error al consultar grupos sanguineos: ' .
        mysqli_error($conBrigadistas)
    );

    http_response_code(500);

    echo json_encode(
        array(
            'err' => true,
            'mensaje' => 'No fue posible cargar los catalogos.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    mysqli_close($conBrigadistas);
    exit();
}

while (
    $filaGrupo = mysqli_fetch_assoc(
        $resultadoGruposSanguineos
    )
) {
    $respuesta['grupos_sanguineos'][] = array(
        'id' => (int) $filaGrupo['id'],
        'nombre' => $filaGrupo['nombre']
    );
}

mysqli_free_result(
    $resultadoGruposSanguineos
);

/*
 * Roles disponibles dentro de la brigada.
 */
$sqlRolesBrigada = "
    SELECT
        PK_rol_brigada AS id,
        nombre_rol AS nombre
    FROM cat_rol_brigada
    ORDER BY PK_rol_brigada ASC
";

$resultadoRolesBrigada = mysqli_query(
    $conBrigadistas,
    $sqlRolesBrigada
);

if (!$resultadoRolesBrigada) {
    error_log(
        'Error al consultar roles de brigada: ' .
        mysqli_error($conBrigadistas)
    );

    http_response_code(500);

    echo json_encode(
        array(
            'err' => true,
            'mensaje' => 'No fue posible cargar los catalogos.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    mysqli_close($conBrigadistas);
    exit();
}

while (
    $filaRol = mysqli_fetch_assoc(
        $resultadoRolesBrigada
    )
) {
    $respuesta['roles_brigada'][] = array(
        'id' => (int) $filaRol['id'],
        'nombre' => $filaRol['nombre']
    );
}

mysqli_free_result(
    $resultadoRolesBrigada
);

/*
 * Áreas de experiencia previa.
 */
$sqlAreasExperiencia = "
    SELECT
        PK_area_exp AS id,
        area AS nombre
    FROM cat_area_experiencia
    ORDER BY PK_area_exp ASC
";

$resultadoAreasExperiencia = mysqli_query(
    $conBrigadistas,
    $sqlAreasExperiencia
);

if (!$resultadoAreasExperiencia) {
    error_log(
        'Error al consultar areas de experiencia: ' .
        mysqli_error($conBrigadistas)
    );

    http_response_code(500);

    echo json_encode(
        array(
            'err' => true,
            'mensaje' => 'No fue posible cargar los catalogos.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    mysqli_close($conBrigadistas);
    exit();
}

while (
    $filaExperiencia = mysqli_fetch_assoc(
        $resultadoAreasExperiencia
    )
) {
    $respuesta['areas_experiencia'][] = array(
        'id' => (int) $filaExperiencia['id'],
        'nombre' => $filaExperiencia['nombre']
    );
}

mysqli_free_result(
    $resultadoAreasExperiencia
);

/*
 * Tipos de formación recibida.
 */
$sqlTiposFormacion = "
    SELECT
        PK_tipo_form AS id,
        formacion AS nombre
    FROM cat_tipo_formacion
    ORDER BY PK_tipo_form ASC
";

$resultadoTiposFormacion = mysqli_query(
    $conBrigadistas,
    $sqlTiposFormacion
);

if (!$resultadoTiposFormacion) {
    error_log(
        'Error al consultar tipos de formacion: ' .
        mysqli_error($conBrigadistas)
    );

    http_response_code(500);

    echo json_encode(
        array(
            'err' => true,
            'mensaje' => 'No fue posible cargar los catalogos.'
        ),
        JSON_UNESCAPED_UNICODE
    );

    mysqli_close($conBrigadistas);
    exit();
}

while (
    $filaFormacion = mysqli_fetch_assoc(
        $resultadoTiposFormacion
    )
) {
    $respuesta['tipos_formacion'][] = array(
        'id' => (int) $filaFormacion['id'],
        'nombre' => $filaFormacion['nombre']
    );
}

mysqli_free_result(
    $resultadoTiposFormacion
);


mysqli_close($conBrigadistas);

echo json_encode(
    $respuesta,
    JSON_UNESCAPED_UNICODE
);