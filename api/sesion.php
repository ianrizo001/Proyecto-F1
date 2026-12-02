<?php

define('SESION_PASIVA', true);
require_once __DIR__ . '/../includes/nucleo.php';

$usuario = $_SESSION['usuario'] ?? null;

if (!$usuario) {
    responder_json(['autenticado' => false]);
}

responder_json([
    'autenticado' => true,
    'nombre' => $usuario['nombre'],
    'rol' => $usuario['rol'],
]);
