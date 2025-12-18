<?php
require_once 'config.php';

// Verificar si es administrador
if (!esAdmin()) {
    header("Location: admin_login.php");
    exit;
}

// Verificar que se haya especificado un archivo para descargar
if (!isset($_GET['archivo']) || empty($_GET['archivo'])) {
    header("Location: admin_depuracion.php");
    exit;
}

$archivo = $_GET['archivo'];
$numero_ot = isset($_GET['ot']) ? $_GET['ot'] : '';

// Verificar que el archivo existe y que esté dentro de la carpeta temp
$ruta_completa = realpath($archivo);
$ruta_temp = realpath('temp');

if (!$ruta_completa || strpos($ruta_completa, $ruta_temp) !== 0 || !file_exists($ruta_completa)) {
    header("Location: admin_depuracion.php");
    exit;
}

// Limpiar cualquier salida previa del buffer
if (ob_get_level()) {
    ob_end_clean();
}

// Configurar las cabeceras para la descarga
$nombre_archivo = basename($archivo);
header('Content-Description: File Transfer');
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $nombre_archivo . '"');
header('Content-Length: ' . filesize($ruta_completa));
header('Content-Transfer-Encoding: binary');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');
header('Expires: 0');

// Leer y enviar el archivo
readfile($ruta_completa);

// Forzar el envío completo del archivo
flush();

// Eliminar el archivo temporal después de la descarga
unlink($ruta_completa);

// Terminar la ejecución
exit;