<?php
// Configuración de la base de datos
$servername = "127.0.0.1";
$username = "root"; // Cambiar por tu usuario de MySQL
$password = "fami123."; // Cambiar por tu contraseña de MySQL
$dbname = "sistema_evidencias";

// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Establecer charset a utf8
$conn->set_charset("utf8");

// Función para limpiar datos de entrada
function limpiarDato($conn, $dato) {
    return $conn->real_escape_string(trim($dato));
}

// Función para obtener ruta de imágenes relativa
function getRutaImagenes() {
    return "uploads/"; // Carpeta donde se guardarán las imágenes
}

// Verificar si es administrador (mediante password)
function esAdmin() {
    if (isset($_SESSION['es_admin']) && $_SESSION['es_admin'] === true) {
        return true;
    }
    return false;
}

// Iniciar sesión para control de admin
session_start();
?>