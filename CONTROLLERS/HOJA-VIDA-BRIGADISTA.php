<?php

session_start();

/*
 * Validar que exista una sesión activa.
 */
if (
    !isset($_SESSION['user']) ||
    empty($_SESSION['user'])
) {
    header('Location: ../');
    exit();
}

/*
 * Obtener información del usuario autenticado.
 */
$usuario = $_SESSION['user']['username'];
$nombre = $_SESSION['user']['nombre'];
$apellido = $_SESSION['user']['apellido'];
$rol = (int) $_SESSION['user']['rol'];

$USUARIO = $_SESSION['user']['username'];

/*
 * Todos los perfiles actuales de KLUSSA
 * pueden ingresar al submódulo.
 */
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

    require_once('../TEMP-RES/header.php');
    require_once('../INTERFACE/404.php');
    require_once('../TEMP-RES/footer.php');

    exit();
}

/*
 * Configurar la navegación específica del módulo.
 */
$moduloNavegacion = 'emergencias';

$tituloPagina =
    'KLUSSA | Hoja de Vida del Brigadista';

$tituloModulo =
    'Gestión de Respuesta ante Emergencias';

$seccionEmergenciasActual =
    'hoja_vida_brigadista';

/*
 * Cargar la interfaz del submódulo.
 */
require_once('../TEMP-RES/header.php');

require_once('../INTERFACE/hoja_vida_brigadista.php');

require_once('../TEMP-RES/footer.php');
