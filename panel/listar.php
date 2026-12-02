<?php

require_once __DIR__ . '/../includes/nucleo.php';
require_once __DIR__ . '/../includes/listas.php';

$usuario = requerir_login();

$q = limpiar($_GET['q'] ?? '');
$categoria = limpiar($_GET['categoria'] ?? '');
$pagina = (int) ($_GET['pagina'] ?? 1);

$html = html_lista_panel($usuario, $q, $categoria, $pagina);

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
echo $html;
