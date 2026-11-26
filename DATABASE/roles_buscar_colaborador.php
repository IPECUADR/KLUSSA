<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

/**
 * Envía una respuesta JSON controlada y finaliza el proceso.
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

/*
 * Validar sesión activa.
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

/*
 * Todos los perfiles actuales de KLUSSA
 * pueden utilizar este módulo.
 */
$rol = (int) ($_SESSION['user']['rol'] ?? 0);

if ($rol < 1 || $rol > 7) {
    responderJson(
        true,
        'No tiene permisos para esta operación.',
        array(),
        403
    );
}

/*
 * La búsqueda solo acepta solicitudes POST.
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
 * Obtener y validar la identificación.
 */
$identificacion = trim(
    (string) ($_POST['identificacion'] ?? '')
);

if (
    $identificacion === '' ||
    !preg_match('/^[0-9]{10}$/', $identificacion)
) {
    responderJson(
        true,
        'Ingrese una identificación válida de 10 dígitos.',
        array(),
        400
    );
}

/*
 * Cargar las dos conexiones.
 *
 * $conRoles:
 * Solo consulta los datos laborales.
 *
 * $conBrigadistas:
 * Consulta si existe un expediente actual.
 */
require_once('../CONFIG/sys.roles.php');
require_once('../CONFIG/sys.brigadistas.php');

if (
    !isset($conRoles) ||
    !($conRoles instanceof mysqli)
) {
    responderJson(
        true,
        'No fue posible consultar la información de Roles.',
        array(),
        500
    );
}

if (
    !isset($conBrigadistas) ||
    !($conBrigadistas instanceof mysqli)
) {
    mysqli_close($conRoles);

    responderJson(
        true,
        'No fue posible consultar los expedientes.',
        array(),
        500
    );
}

mysqli_set_charset($conRoles, 'utf8mb4');
mysqli_set_charset($conBrigadistas, 'utf8mb4');

/*
 * Consultar colaborador en la base de Roles.
 *
 * No se consulta area_persona.
 * No se devuelve la ruta de firm_p al navegador.
 */
$sqlPersona = "
    SELECT
        p.PK_persona,
        p.ci_p,
        p.nom_p,
        p.ap_p,
        p.telf_p,
        p.firm_p,
        p.status_p,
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
        'Error al preparar consulta en Roles: ' .
        mysqli_error($conRoles)
    );

    mysqli_close($conRoles);
    mysqli_close($conBrigadistas);

    responderJson(
        true,
        'No fue posible consultar al colaborador.',
        array(),
        500
    );
}

mysqli_stmt_bind_param(
    $stmtPersona,
    's',
    $identificacion
);

if (!mysqli_stmt_execute($stmtPersona)) {
    error_log(
        'Error al ejecutar consulta en Roles: ' .
        mysqli_stmt_error($stmtPersona)
    );

    mysqli_stmt_close($stmtPersona);
    mysqli_close($conRoles);
    mysqli_close($conBrigadistas);

    responderJson(
        true,
        'No fue posible consultar al colaborador.',
        array(),
        500
    );
}

$resultadoPersona = mysqli_stmt_get_result(
    $stmtPersona
);

$persona = mysqli_fetch_assoc(
    $resultadoPersona
);

mysqli_stmt_close($stmtPersona);

if (!$persona) {
    mysqli_close($conRoles);
    mysqli_close($conBrigadistas);

    responderJson(
        true,
        'No se encontró al colaborador en la base de Roles.',
        array(),
        404
    );
}

/*
 * Comprobar si existe una firma PNG válida.
 *
 * No se devuelve la ruta real al navegador.
 */
$referenciaFirma = trim(
    (string) $persona['firm_p']
);

$tieneFirma = (
    $referenciaFirma !== '' &&
    strcasecmp($referenciaFirma, 'N/A') !== 0 &&
    preg_match('/\.png$/i', $referenciaFirma) === 1
);

/*
 * Consultar si existe una versión actual
 * en la base de Brigadistas.
 */
$sqlExpediente = "
    SELECT
        b.PK_brigadista,
        b.numero_version,
        b.FK_estado_expediente,
        e.nombre_estado
    FROM hse_brigadista AS b
    INNER JOIN cat_estado_expediente AS e
        ON e.PK_estado_expediente =
            b.FK_estado_expediente
    WHERE b.FK_persona = ?
      AND b.es_version_actual = 1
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

    mysqli_close($conRoles);
    mysqli_close($conBrigadistas);

    responderJson(
        true,
        'No fue posible comprobar el expediente.',
        array(),
        500
    );
}

mysqli_stmt_bind_param(
    $stmtExpediente,
    's',
    $identificacion
);

if (!mysqli_stmt_execute($stmtExpediente)) {
    error_log(
        'Error al ejecutar consulta de expediente: ' .
        mysqli_stmt_error($stmtExpediente)
    );

    mysqli_stmt_close($stmtExpediente);
    mysqli_close($conRoles);
    mysqli_close($conBrigadistas);

    responderJson(
        true,
        'No fue posible comprobar el expediente.',
        array(),
        500
    );
}

$resultadoExpediente = mysqli_stmt_get_result(
    $stmtExpediente
);

$expediente = mysqli_fetch_assoc(
    $resultadoExpediente
);

mysqli_stmt_close($stmtExpediente);

mysqli_close($conRoles);
mysqli_close($conBrigadistas);

/*
 * Preparar la respuesta para el formulario.
 */
$nombresCompletos = trim(
    $persona['nom_p'] . ' ' . $persona['ap_p']
);

$datosExpediente = null;

if ($expediente) {
    $datosExpediente = array(
        'id' => (int) $expediente['PK_brigadista'],
        'numero_version' =>
            (int) $expediente['numero_version'],
        'id_estado' =>
            (int) $expediente['FK_estado_expediente'],
        'estado' =>
            $expediente['nombre_estado']
    );
}

responderJson(
    false,
    'Colaborador encontrado correctamente.',
    array(
        'colaborador' => array(
            'referencia_persona' =>
                $persona['PK_persona'],
            'identificacion' =>
                $persona['ci_p'],
            'nombres_completos' =>
                $nombresCompletos,
            'telefono' =>
                $persona['telf_p'],
            'cargo' =>
                $persona['cargo_cg'],
            'estado_roles' =>
                (int) $persona['status_p'],
            'tiene_firma' =>
                $tieneFirma
        ),
        'tiene_expediente_actual' =>
            $expediente !== null,
        'expediente_actual' =>
            $datosExpediente
    )
);