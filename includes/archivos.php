<?php

function mime_archivo(string $ruta): string
{
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($ruta);
        return is_string($mime) ? $mime : '';
    }
    $info = @getimagesize($ruta);
    if ($info !== false && isset($info['mime'])) {
        return (string) $info['mime'];
    }
    $manejador = @fopen($ruta, 'rb');
    if ($manejador) {
        $cabecera = fread($manejador, 5);
        fclose($manejador);
        if ($cabecera === '%PDF-') {
            return 'application/pdf';
        }
    }
    return '';
}

function subir_archivo($archivo, string $tipo): array
{
    $vacio = ['ok' => true, 'ruta' => null, 'nombre' => null, 'error' => null];
    if (!is_array($archivo) || !isset($archivo['error'])) {
        return $vacio;
    }
    $etiqueta = $tipo === 'imagen' ? 'La imagen' : 'El PDF';
    $fallo = function (string $mensaje): array {
        return ['ok' => false, 'ruta' => null, 'nombre' => null, 'error' => $mensaje];
    };
    if (is_array($archivo['error'])) {
        return $fallo($etiqueta . ' no es válido.');
    }
    if ($archivo['error'] === UPLOAD_ERR_NO_FILE) {
        return $vacio;
    }
    if ($archivo['error'] === UPLOAD_ERR_INI_SIZE || $archivo['error'] === UPLOAD_ERR_FORM_SIZE) {
        return $fallo($etiqueta . ' supera el tamaño permitido.');
    }
    if ($archivo['error'] !== UPLOAD_ERR_OK) {
        return $fallo('No se pudo recibir el archivo. ' . $etiqueta . ' no se guardó.');
    }
    $maximo = (int) config($tipo === 'imagen' ? 'max_imagen' : 'max_pdf');
    $tamano = (int) $archivo['size'];
    if ($tamano <= 0 || $tamano > $maximo) {
        return $fallo($etiqueta . ' debe pesar máximo ' . round($maximo / 1048576) . ' MB.');
    }
    $temporal = (string) $archivo['tmp_name'];
    if (!is_uploaded_file($temporal)) {
        return $fallo($etiqueta . ' no es válido.');
    }
    $permitidos = $tipo === 'imagen'
        ? ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp']
        : ['application/pdf' => 'pdf'];
    $mime = mime_archivo($temporal);
    if (!isset($permitidos[$mime])) {
        $formatos = $tipo === 'imagen' ? 'JPG, PNG o WEBP' : 'PDF';
        return $fallo($etiqueta . ' debe estar en formato ' . $formatos . '.');
    }
    if ($tipo === 'imagen' && @getimagesize($temporal) === false) {
        return $fallo($etiqueta . ' está dañada o no es una imagen válida.');
    }
    if ($tipo === 'pdf') {
        $manejador = @fopen($temporal, 'rb');
        $cabecera = $manejador ? fread($manejador, 5) : '';
        if ($manejador) {
            fclose($manejador);
        }
        if ($cabecera !== '%PDF-') {
            return $fallo($etiqueta . ' está dañado o no es un PDF válido.');
        }
    }
    $relativa = $tipo === 'imagen' ? 'uploads/imagenes' : 'uploads/pdf';
    $directorio = dirname(__DIR__) . '/' . $relativa;
    if (!is_dir($directorio) && !@mkdir($directorio, 0755, true)) {
        return $fallo('No se pudo preparar la carpeta de archivos en el servidor.');
    }
    $nombreFinal = bin2hex(random_bytes(16)) . '.' . $permitidos[$mime];
    if (!@move_uploaded_file($temporal, $directorio . '/' . $nombreFinal)) {
        return $fallo('No se pudo guardar el archivo en el servidor.');
    }
    @chmod($directorio . '/' . $nombreFinal, 0644);
    $original = pathinfo((string) ($archivo['name'] ?? 'documento'), PATHINFO_FILENAME);
    $original = (string) preg_replace('/[^\p{L}\p{N} _\-\.]/u', '', $original);
    $original = mb_substr(trim($original), 0, 100, 'UTF-8');
    if ($original === '') {
        $original = 'documento';
    }
    return [
        'ok' => true,
        'ruta' => $relativa . '/' . $nombreFinal,
        'nombre' => $original . '.pdf',
        'error' => null,
    ];
}

function borrar_archivo(?string $ruta): void
{
    if (!$ruta || !preg_match('#^uploads/(imagenes|pdf)/[a-f0-9]{32}\.(jpg|png|webp|pdf)$#', $ruta)) {
        return;
    }
    $completa = dirname(__DIR__) . '/' . $ruta;
    if (is_file($completa)) {
        @unlink($completa);
    }
}

function texto_plano(string $html): string
{
    $texto = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim((string) preg_replace('/[\s\x{00A0}]+/u', ' ', $texto));
}

function sanear_html(string $html): string
{
    $permitidas = '<p><br><strong><b><em><i><s><ul><ol><li><h2><h3><h4><blockquote><a><table><thead><tbody><tr><th><td><figure><hr>';
    $html = strip_tags($html, $permitidas);
    if (trim($html) === '') {
        return '';
    }
    $documento = new DOMDocument('1.0', 'UTF-8');
    $previo = libxml_use_internal_errors(true);
    $documento->loadHTML('<?xml encoding="UTF-8"><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($previo);
    $raiz = $documento->getElementsByTagName('div')->item(0);
    if (!$raiz) {
        return '';
    }
    $xpath = new DOMXPath($documento);
    foreach ($xpath->query('.//*', $raiz) as $nodo) {
        $quitar = [];
        $esEnlace = strtolower($nodo->nodeName) === 'a';
        foreach ($nodo->attributes as $atributo) {
            $nombre = strtolower($atributo->nodeName);
            if ($esEnlace && $nombre === 'href' && preg_match('#^(https?://|mailto:)#i', trim($atributo->nodeValue))) {
                continue;
            }
            $quitar[] = $atributo->nodeName;
        }
        foreach ($quitar as $nombre) {
            $nodo->removeAttribute($nombre);
        }
        if ($esEnlace) {
            $nodo->setAttribute('target', '_blank');
            $nodo->setAttribute('rel', 'noopener noreferrer');
        }
    }
    $salida = '';
    foreach ($raiz->childNodes as $hijo) {
        $salida .= $documento->saveHTML($hijo);
    }
    return trim($salida);
}
