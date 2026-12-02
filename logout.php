<?php

require_once __DIR__ . '/includes/nucleo.php';

if (autenticado()) {
    cerrar_sesion();
    flash('success', 'Cerraste sesión correctamente.');
}

redirigir('login.php');
