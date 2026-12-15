<?php

session_start();

/*
 * Validar sesión activa.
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
 * Todos los perfiles actuales de KLUSSA pueden acceder:
 *
 * 1 = Desarrollo
 * 2 = Administrador
 * 3 = Salud
 * 4 = HSE
 * 5 = Desechos KDE
 * 6 = Salud / PMA
 * 7 = Desechos / PMA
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
    'KLUSSA | Gestión de Respuesta ante Emergencias';

$tituloModulo =
    'Gestión de Respuesta ante Emergencias';

$seccionEmergenciasActual =
    'inicio';

/*
 * Cargar plantilla principal del módulo.
 */
require_once('../TEMP-RES/header.php');
require_once(
    '../INTERFACE/gestion_respuesta_emergencias.php'
);
require_once('../TEMP-RES/footer.php');
