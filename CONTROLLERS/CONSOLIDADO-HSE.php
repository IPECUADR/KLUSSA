<?php
// Controlador para manejo de consolidado de HSE en excel por victor Alvarez
session_start();

// Validar sesión
if (!isset($_SESSION['user']) || empty($_SESSION['user'])) {
    header("Location: ../");
    exit();
}

// Obtener datos del usuario
$usuario = $_SESSION['user']['username'];
$nombre = $_SESSION['user']['nombre'];
$apellido = $_SESSION['user']['apellido'];
$rol = $_SESSION['user']['rol'];
$USUARIO = $_SESSION['user']['username'];

require_once('../TEMP-RES/header.php');
require_once('../INTERFACE/consolidado_hse.php');
require_once('../TEMP-RES/footer.php');
