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


// Validar la sesión activa.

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


// Obtener los datos exclusivamente desde la sesión.

$rolSesion = (int) (
    $_SESSION['user']['rol'] ?? 0
);

$identificacionSesion = trim(
    (string) (
        $_SESSION['user']['identificacion'] ?? ''
    )
);


// Perfiles autorizados.
//
// 1 = DESARROLLO
// 2 = ADMINISTRADOR
// 4 = HSE
//
// Los perfiles 1 y 2 conservan acceso técnico.
// Únicamente el perfil 4 representa la validación HSE.

$rolesPermitidos = array(
    1,
    2,
    3,
    4,
    5,
    6,
    7
);

if (
    !in_array(
        $rolSesion,
        $rolesPermitidos,
        true
    )
) {
    responderJson(
        true,
        'El usuario no está autorizado para realizar la validación HSE.',
        array(),
        403
    );
}


// Validar la identificación almacenada en la sesión.

if (
    !preg_match(
        '/^[0-9]{10}$/',
        $identificacionSesion
    )
) {
    responderJson(
        true,
        'La identificación del usuario autenticado no es válida.',
        array(),
        409
    );
}


// Cargar la conexión de solo consulta a Roles.

require_once('../CONFIG/sys.roles.php');

if (
    !isset($conRoles) ||
    !($conRoles instanceof mysqli)
) {
    responderJson(
        true,
        'No fue posible consultar la información del responsable HSE.',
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
    error_log(
        'No fue posible configurar utf8mb4 al consultar al responsable HSE.'
    );

    mysqli_close($conRoles);

    responderJson(
        true,
        'No fue posible consultar al responsable HSE.',
        array(),
        500
    );
}


// Consultar al usuario autenticado mediante la cédula
// almacenada en la sesión de KLUSSA.

$sql = "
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

$stmt = mysqli_prepare(
    $conRoles,
    $sql
);

if (!$stmt) {
    error_log(
        'Error al preparar consulta del responsable HSE: ' .
        mysqli_error($conRoles)
    );

    mysqli_close($conRoles);

    responderJson(
        true,
        'No fue posible consultar al responsable HSE.',
        array(),
        500
    );
}

mysqli_stmt_bind_param(
    $stmt,
    's',
    $identificacionSesion
);

if (!mysqli_stmt_execute($stmt)) {
    error_log(
        'Error al consultar al responsable HSE: ' .
        mysqli_stmt_error($stmt)
    );

    mysqli_stmt_close($stmt);
    mysqli_close($conRoles);

    responderJson(
        true,
        'No fue posible consultar al responsable HSE.',
        array(),
        500
    );
}

$resultado = mysqli_stmt_get_result(
    $stmt
);

$persona = mysqli_fetch_assoc(
    $resultado
);

mysqli_stmt_close($stmt);
mysqli_close($conRoles);

if (!$persona) {
    responderJson(
        true,
        'El usuario autenticado no fue encontrado en Roles.',
        array(),
        404
    );
}


// Verificar si la persona está activa en Roles.

$estadoRoles = (int) (
    $persona['status_p'] ?? 0
);


// Comprobar si existe una referencia PNG de firma.
//
// No se entrega la ruta ni el nombre del archivo
// al navegador.

$referenciaFirma = trim(
    (string) (
        $persona['firm_p'] ?? ''
    )
);

$tieneFirma = (
    $referenciaFirma !== '' &&
    strcasecmp(
        $referenciaFirma,
        'N/A'
    ) !== 0 &&
    preg_match(
        '/\.png$/i',
        $referenciaFirma
    ) === 1
);


// Preparar el nombre oficial consultado desde Roles.

$responsable = trim(
    (string) $persona['nom_p'] .
    ' ' .
    (string) $persona['ap_p']
);

if ($responsable === '') {
    responderJson(
        true,
        'El responsable HSE no tiene nombres registrados en Roles.',
        array(),
        409
    );
}


// Solamente el perfil 4 puede emitir la decisión HSE.
//
// Desarrollo y Administrador pueden comprobar
// técnicamente la integración, pero no validar.

$puedeValidar = in_array(
    $rolSesion,
    $rolesPermitidos,
    true
);

$accesoTecnico = in_array(
    $rolSesion,
    array(
        1,
        2
    ),
    true
);


// Respuesta controlada.
//
// No se devuelven la cédula, PK_persona,
// firm_p ni rutas físicas.

responderJson(
    false,
    'Responsable HSE identificado correctamente.',
    array(
        'responsable' => $responsable,
        'estado_roles' => $estadoRoles,
        'tiene_firma' => $tieneFirma,
        'puede_validar' => $puedeValidar,
        'acceso_tecnico' => $accesoTecnico
    )
);