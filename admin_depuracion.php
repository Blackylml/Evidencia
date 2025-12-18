<?php
require_once 'config.php';

// Verificar si es administrador
if (!esAdmin()) {
    header("Location: admin_login.php");
    exit;
}

$mensaje = '';
$tipo_mensaje = '';

// Procesar la eliminación de evidencias
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion']) && $_POST['accion'] == 'eliminar_evidencias') {
    if (isset($_POST['id_ot']) && !empty($_POST['id_ot'])) {
        $id_ot = intval($_POST['id_ot']);
        
        // Obtener todas las evidencias de esta OT para eliminar los archivos físicos
        $query = "SELECT ruta_foto FROM evidencias WHERE id_ot = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id_ot);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $archivos_eliminados = 0;
        $errores_eliminacion = 0;
        
        // Eliminar cada archivo físico
        while ($row = $result->fetch_assoc()) {
            if (file_exists($row['ruta_foto'])) {
                if (unlink($row['ruta_foto'])) {
                    $archivos_eliminados++;
                } else {
                    $errores_eliminacion++;
                }
            }
        }
        
        // Eliminar los registros de la base de datos
        $query = "DELETE FROM evidencias WHERE id_ot = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id_ot);
        
        if ($stmt->execute()) {
            $registros_eliminados = $stmt->affected_rows;
            $mensaje = "Depuración completada: $registros_eliminados registros y $archivos_eliminados archivos fueron eliminados.";
            if ($errores_eliminacion > 0) {
                $mensaje .= " Hubo $errores_eliminacion errores al eliminar archivos físicos.";
            }
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al eliminar las evidencias de la base de datos.";
            $tipo_mensaje = "danger";
        }
    } else {
        $mensaje = "Orden de trabajo no válida.";
        $tipo_mensaje = "danger";
    }
}

// Función para crear un archivo ZIP con las evidencias de una OT
function generarZIP($id_ot, $conn) {
    // Obtener información de la OT
    $query = "SELECT numero_ot FROM ordenes_trabajo WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id_ot);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $numero_ot = $row['numero_ot'];
        
        // Crear nombre del archivo ZIP
        $zip_filename = 'depuracion_ot_' . $numero_ot . '_' . date('Ymd_His') . '.zip';
        $zip_filepath = 'temp/' . $zip_filename;
        
        // Crear directorio temporal si no existe
        if (!is_dir('temp')) {
            mkdir('temp', 0777, true);
        }
        
        // Obtener todas las evidencias de esta OT
        $query = "SELECT e.*, o.numero_ot, i.nombre as nombre_inspector 
                  FROM evidencias e 
                  JOIN ordenes_trabajo o ON e.id_ot = o.id 
                  JOIN inspectores i ON e.id_inspector = i.id 
                  WHERE e.id_ot = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id_ot);
        $stmt->execute();
        $result = $stmt->get_result();
        
        // Verificar si hay evidencias
        if ($result->num_rows == 0) {
            return false;
        }
        
        // Crear el archivo ZIP
        $zip = new ZipArchive();
        if ($zip->open($zip_filepath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return false;
        }
        
        // Crear carpetas para cada área
        $areas = ['procesos', 'maquinados', 'embarque'];
        foreach ($areas as $area) {
            // Crear directorios dentro del ZIP para cada área
            $zip->addEmptyDir($area);
        }
        
        // Agregar las evidencias al ZIP organizadas por carpetas según su área
        while ($row = $result->fetch_assoc()) {
            if (file_exists($row['ruta_foto'])) {
                // Crear un nombre descriptivo para el archivo dentro del ZIP
                $area = $row['area'];
                $fecha = date('Y-m-d_H-i-s', strtotime($row['fecha_subida']));
                $inspector = $row['nombre_inspector'];
                
                // Obtener la extensión del archivo original
                $extension = pathinfo($row['ruta_foto'], PATHINFO_EXTENSION);
                
                // Crear un nombre único para el archivo
                $nombre_archivo = "OT{$row['numero_ot']}_{$fecha}_{$inspector}_ID{$row['id']}.{$extension}";
                
                // Agregar archivo al ZIP dentro de la carpeta correspondiente a su área
                $zip->addFile($row['ruta_foto'], $area . '/' . $nombre_archivo);
                
                // Si hay comentario, crear un archivo de texto con el mismo nombre dentro de la misma carpeta
                if (!empty($row['comentario'])) {
                    $nombre_comentario = pathinfo($nombre_archivo, PATHINFO_FILENAME) . "_comentario.txt";
                    $zip->addFromString($area . '/' . $nombre_comentario, $row['comentario']);
                }
            }
        }
        
        // Agregar un archivo con el resumen de evidencias en la raíz del ZIP
        $query = "SELECT COUNT(*) as total, area FROM evidencias WHERE id_ot = ? GROUP BY area";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id_ot);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $resumen = "RESUMEN DE EVIDENCIAS DEPURADAS\n";
        $resumen .= "==============================\n";
        $resumen .= "Orden de Trabajo: " . $numero_ot . "\n";
        $resumen .= "Fecha de depuración: " . date('Y-m-d H:i:s') . "\n\n";
        $resumen .= "CANTIDAD DE EVIDENCIAS POR ÁREA:\n";
        
        $total_evidencias = 0;
        $evidencias_por_area = [];
        
        while ($row = $result->fetch_assoc()) {
            $resumen .= "- " . ucfirst($row['area']) . ": " . $row['total'] . "\n";
            $total_evidencias += $row['total'];
            $evidencias_por_area[$row['area']] = $row['total'];
        }
        
        // Marcar áreas sin evidencias
        foreach ($areas as $area) {
            if (!isset($evidencias_por_area[$area])) {
                $resumen .= "- " . ucfirst($area) . ": 0\n";
            }
        }
        
        $resumen .= "\nTotal de evidencias: " . $total_evidencias . "\n";
        $zip->addFromString('resumen.txt', $resumen);

        // Cerrar el ZIP y verificar que se cerró correctamente
        if ($zip->close() !== true) {
            // Si hubo error al cerrar, eliminar el archivo parcial
            if (file_exists($zip_filepath)) {
                unlink($zip_filepath);
            }
            return false;
        }

        // Verificar que el archivo ZIP se creó correctamente y tiene tamaño
        if (!file_exists($zip_filepath) || filesize($zip_filepath) == 0) {
            if (file_exists($zip_filepath)) {
                unlink($zip_filepath);
            }
            return false;
        }

        return $zip_filepath;
    }
    
    return false;
}

// Procesar la descarga del ZIP
if (isset($_GET['descargar']) && is_numeric($_GET['descargar'])) {
    $id_ot = intval($_GET['descargar']);
    $zip_file = generarZIP($id_ot, $conn);
    
    if ($zip_file !== false) {
        // Obtener número de OT para el mensaje
        $query = "SELECT numero_ot FROM ordenes_trabajo WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id_ot);
        $stmt->execute();
        $result = $stmt->get_result();
        $numero_ot = $result->fetch_assoc()['numero_ot'];
        
        // Redirigir a la página de descarga
        header("Location: descargar.php?archivo=" . urlencode($zip_file) . "&ot=" . urlencode($numero_ot));
        exit;
    } else {
        $mensaje = "No se pudieron encontrar evidencias para esta orden de trabajo o hubo un error al crear el archivo ZIP.";
        $tipo_mensaje = "danger";
    }
}

// Obtener todas las órdenes de trabajo con evidencias y su conteo
$query = "SELECT o.id, o.numero_ot, o.descripcion, o.estado, 
         (SELECT COUNT(*) FROM evidencias WHERE id_ot = o.id) as total_evidencias,
         MIN(e.fecha_subida) as primera_evidencia,
         MAX(e.fecha_subida) as ultima_evidencia
         FROM ordenes_trabajo o
         JOIN evidencias e ON o.id = e.id_ot
         GROUP BY o.id 
         HAVING total_evidencias > 0
         ORDER BY o.estado, o.fecha_creacion DESC";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Depuración de Evidencias</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <style>
        body {
            padding-top: 20px;
            background-color: #f8f9fa;
        }
        .logo-container {
            text-align: center;
            margin-bottom: 20px;
        }
        .logo-container img {
            max-height: 80px;
        }
        .admin-container {
            max-width: 1000px;
            margin: 0 auto;
        }
        .card {
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .table {
            margin-bottom: 0;
        }
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .btn-action {
            margin-right: 5px;
        }
        .badge-count {
            font-size: 0.9rem;
            margin-left: 5px;
        }
        .info-box {
            background-color: #e9ecef;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .estado-completada {
            background-color: #d1e7dd;
        }
        .estado-cancelada {
            background-color: #f8d7da;
        }
        .estado-activa {
            background-color: #fff3cd;
        }
        .delete-confirm {
            padding: 20px;
            background-color: #f8d7da;
            border-radius: 5px;
            display: none;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo-container">
            <!-- Espacio para el logo -->
            <img src="logo.png" alt="Logo de la Empresa" class="img-fluid">
        </div>
        
        <div class="admin-container">
            <div class="admin-header">
                <h1>Depuración de Evidencias</h1>
                <a href="admin_panel.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
            
            <?php if ($mensaje): ?>
            <div class="alert alert-<?php echo $tipo_mensaje; ?>" role="alert">
                <?php echo $mensaje; ?>
            </div>
            <?php endif; ?>
            
            <div class="info-box">
                <h5><i class="fas fa-info-circle"></i> Información</h5>
                <p>Este módulo permite descargar y eliminar evidencias fotográficas para liberar espacio en el servidor. El proceso funciona en dos pasos:</p>
                <ol>
                    <li>Descargar las evidencias en un archivo ZIP como respaldo.</li>
                    <li>Eliminar las evidencias del servidor después de verificar el respaldo.</li>
                </ol>
                <p class="text-danger"><strong>Importante:</strong> La eliminación es permanente y no se puede deshacer. Asegúrese de descargar y verificar el archivo ZIP antes de eliminar.</p>
            </div>
            
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Órdenes de Trabajo con Evidencias</h5>
                    
                    <?php if ($result && $result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Número OT</th>
                                    <th>Descripción</th>
                                    <th>Estado</th>
                                    <th>Evidencias</th>
                                    <th>Fecha Primera Evidencia</th>
                                    <th>Fecha Última Evidencia</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                <tr class="<?php 
                                    if ($row['estado'] == 'completada') echo 'estado-completada';
                                    else if ($row['estado'] == 'cancelada') echo 'estado-cancelada';
                                    else if ($row['estado'] == 'activa') echo 'estado-activa';
                                ?>">
                                    <td><?php echo htmlspecialchars($row['numero_ot']); ?></td>
                                    <td><?php echo htmlspecialchars($row['descripcion']); ?></td>
                                    <td>
                                        <?php 
                                        $badge_class = '';
                                        switch ($row['estado']) {
                                            case 'activa':
                                                $badge_class = 'bg-warning';
                                                break;
                                            case 'completada':
                                                $badge_class = 'bg-success';
                                                break;
                                            case 'cancelada':
                                                $badge_class = 'bg-danger';
                                                break;
                                        }
                                        ?>
                                        <span class="badge <?php echo $badge_class; ?>">
                                            <?php echo ucfirst(htmlspecialchars($row['estado'])); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-info badge-count">
                                            <?php echo $row['total_evidencias']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($row['primera_evidencia'])); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($row['ultima_evidencia'])); ?></td>
                                    <td>
                                        <a href="?descargar=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary btn-action" title="Descargar Evidencias">
                                            <i class="fas fa-download"></i>
                                        </a>
                                        <a href="admin_evidencias.php?ot=<?php echo $row['id']; ?>" class="btn btn-sm btn-info btn-action" title="Ver Evidencias">
                                            <i class="fas fa-images"></i>
                                        </a>
                                        <button type="button" class="btn btn-sm btn-danger btn-action show-delete-confirm" 
                                                data-id="<?php echo $row['id']; ?>"
                                                data-ot="<?php echo htmlspecialchars($row['numero_ot']); ?>"
                                                data-count="<?php echo $row['total_evidencias']; ?>"
                                                title="Eliminar Evidencias">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        
                                        <!-- Formulario de confirmación oculto -->
                                        <div id="delete-confirm-<?php echo $row['id']; ?>" class="delete-confirm">
                                            <p><strong>¿Está seguro de eliminar las <?php echo $row['total_evidencias']; ?> evidencias de la OT <?php echo htmlspecialchars($row['numero_ot']); ?>?</strong></p>
                                            <p class="text-danger">Esta acción eliminará permanentemente todas las evidencias fotográficas asociadas a esta orden de trabajo.</p>
                                            <form method="post" action="">
                                                <input type="hidden" name="accion" value="eliminar_evidencias">
                                                <input type="hidden" name="id_ot" value="<?php echo $row['id']; ?>">
                                                
                                                <div class="form-check mb-3">
                                                    <input class="form-check-input" type="checkbox" id="confirmar-<?php echo $row['id']; ?>" required>
                                                    <label class="form-check-label" for="confirmar-<?php echo $row['id']; ?>">
                                                        Confirmo que he descargado y verificado el archivo ZIP de respaldo
                                                    </label>
                                                </div>
                                                
                                                <div class="d-flex justify-content-end">
                                                    <button type="button" class="btn btn-secondary me-2 cancel-delete">Cancelar</button>
                                                    <button type="submit" class="btn btn-danger">Eliminar Definitivamente</button>
                                                </div>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-info">
                        No hay órdenes de trabajo con evidencias.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Script para mostrar/ocultar la confirmación de eliminación
        document.addEventListener('DOMContentLoaded', function() {
            // Mostrar confirmación
            document.querySelectorAll('.show-delete-confirm').forEach(function(button) {
                button.addEventListener('click', function() {
                    const id = this.getAttribute('data-id');
                    document.getElementById('delete-confirm-' + id).style.display = 'block';
                    this.style.display = 'none';
                });
            });
            
            // Cancelar eliminación
            document.querySelectorAll('.cancel-delete').forEach(function(button) {
                button.addEventListener('click', function() {
                    const container = this.closest('.delete-confirm');
                    container.style.display = 'none';
                    
                    // Mostrar el botón de eliminar nuevamente
                    const row = container.closest('tr');
                    row.querySelector('.show-delete-confirm').style.display = 'inline-block';
                });
            });
        });
    </script>
</body>
</html>