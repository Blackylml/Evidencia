<?php
require_once 'config.php';

// Verificar si es administrador
if (!esAdmin()) {
    header("Location: admin_login.php");
    exit;
}

$mensaje = '';
$tipo_mensaje = '';

// Filtros
$filtro_ot = isset($_GET['ot']) ? intval($_GET['ot']) : 0;
$filtro_inspector = isset($_GET['inspector']) ? intval($_GET['inspector']) : 0;
$filtro_area = isset($_GET['area']) ? $_GET['area'] : '';

// Paginación
$pagina_actual = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$registros_por_pagina = 20; // Puedes ajustar este número
$offset = ($pagina_actual - 1) * $registros_por_pagina;

// Eliminar evidencia
if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    
    // Primero obtener la ruta de la imagen para eliminarla
    $query = "SELECT ruta_foto FROM evidencias WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($row = $result->fetch_assoc()) {
        $ruta_foto = $row['ruta_foto'];
        
        // Eliminar el registro de la base de datos
        $query = "DELETE FROM evidencias WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            // Eliminar el archivo físico si existe
            if (file_exists($ruta_foto)) {
                unlink($ruta_foto);
            }
            
            $mensaje = "Evidencia eliminada con éxito";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al eliminar la evidencia";
            $tipo_mensaje = "danger";
        }
    }
}

// Construir la consulta con los filtros
$where_clauses = array();
$params = array();
$types = '';

if ($filtro_ot > 0) {
    $where_clauses[] = "e.id_ot = ?";
    $params[] = $filtro_ot;
    $types .= 'i';
}

if ($filtro_inspector > 0) {
    $where_clauses[] = "e.id_inspector = ?";
    $params[] = $filtro_inspector;
    $types .= 'i';
}

if (!empty($filtro_area)) {
    $where_clauses[] = "e.area = ?";
    $params[] = $filtro_area;
    $types .= 's';
}

$where_sql = '';
if (!empty($where_clauses)) {
    $where_sql = "WHERE " . implode(" AND ", $where_clauses);
}

// Consulta para contar el total de registros
$count_query = "SELECT COUNT(*) as total 
                FROM evidencias e 
                JOIN ordenes_trabajo o ON e.id_ot = o.id 
                JOIN inspectores i ON e.id_inspector = i.id 
                $where_sql";

$count_stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_registros = $count_result->fetch_assoc()['total'];
$total_paginas = ceil($total_registros / $registros_por_pagina);

// Consulta principal con paginación
$query = "SELECT e.*, o.numero_ot, i.nombre as nombre_inspector 
          FROM evidencias e 
          JOIN ordenes_trabajo o ON e.id_ot = o.id 
          JOIN inspectores i ON e.id_inspector = i.id 
          $where_sql 
          ORDER BY e.fecha_subida DESC 
          LIMIT ? OFFSET ?";

// Agregar parámetros de paginación
$params[] = $registros_por_pagina;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// Obtener todas las órdenes de trabajo para el filtro
$query_ot = "SELECT id, numero_ot FROM ordenes_trabajo ORDER BY numero_ot";
$result_ot = $conn->query($query_ot);

// Obtener todos los inspectores para el filtro
$query_inspector = "SELECT id, nombre FROM inspectores ORDER BY nombre";
$result_inspector = $conn->query($query_inspector);

// Función para construir URL con parámetros
function construir_url($pagina, $filtro_ot, $filtro_inspector, $filtro_area) {
    $params = array();
    if ($pagina > 1) $params[] = "pagina=$pagina";
    if ($filtro_ot > 0) $params[] = "ot=$filtro_ot";
    if ($filtro_inspector > 0) $params[] = "inspector=$filtro_inspector";
    if (!empty($filtro_area)) $params[] = "area=" . urlencode($filtro_area);
    
    return "admin_evidencias.php" . (!empty($params) ? "?" . implode("&", $params) : "");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evidencias Fotográficas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.1/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css">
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
            max-width: 1200px;
            margin: 0 auto;
        }
        .card {
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .evidence-img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 5px;
            cursor: pointer;
            transition: opacity 0.3s;
        }
        .evidence-img:hover {
            opacity: 0.8;
        }
        .evidence-card {
            height: 100%;
            transition: transform 0.2s;
        }
        .evidence-card:hover {
            transform: translateY(-5px);
        }
        .filter-form {
            background-color: #f1f1f1;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .area-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            z-index: 1;
        }
        .pagination-info {
            text-align: center;
            margin: 20px 0;
            color: #6c757d;
        }
        .loading-placeholder {
            min-height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        /* Lazy loading styles */
        .evidence-img[data-src] {
            background: #f8f9fa;
            background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 40 40"><rect width="40" height="40" fill="%23ddd"/><text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" fill="%23999" font-family="Arial" font-size="10">Cargando...</text></svg>');
            background-repeat: no-repeat;
            background-position: center;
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
                <div>
                    <h1>Evidencias Fotográficas</h1>
                    <div class="pagination-info">
                        Mostrando <?php echo $total_registros > 0 ? (($pagina_actual - 1) * $registros_por_pagina + 1) : 0; ?> 
                        - <?php echo min($pagina_actual * $registros_por_pagina, $total_registros); ?> 
                        de <?php echo $total_registros; ?> evidencias
                    </div>
                </div>
                <a href="admin_panel.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
            
            <?php if ($mensaje): ?>
            <div class="alert alert-<?php echo $tipo_mensaje; ?>" role="alert">
                <?php echo $mensaje; ?>
            </div>
            <?php endif; ?>
            
            <!-- Filtros -->
            <div class="card">
                <div class="card-body filter-form">
                    <h5 class="card-title">
                        <i class="fas fa-filter"></i> Filtros
                        <?php if ($filtro_ot > 0 || $filtro_inspector > 0 || !empty($filtro_area)): ?>
                            <span class="badge bg-info">Filtros activos</span>
                        <?php endif; ?>
                    </h5>
                    <form method="get" action="" class="row g-3">
                        <div class="col-md-4">
                            <label for="ot" class="form-label">Orden de Trabajo</label>
                            <select class="form-select" id="ot" name="ot">
                                <option value="0">Todas</option>
                                <?php while ($row_ot = $result_ot->fetch_assoc()): ?>
                                <option value="<?php echo $row_ot['id']; ?>" <?php echo ($filtro_ot == $row_ot['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($row_ot['numero_ot']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="inspector" class="form-label">Inspector</label>
                            <select class="form-select" id="inspector" name="inspector">
                                <option value="0">Todos</option>
                                <?php while ($row_inspector = $result_inspector->fetch_assoc()): ?>
                                <option value="<?php echo $row_inspector['id']; ?>" <?php echo ($filtro_inspector == $row_inspector['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($row_inspector['nombre']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="area" class="form-label">Área</label>
                            <select class="form-select" id="area" name="area">
                                <option value="">Todas</option>
                                <option value="procesos" <?php echo ($filtro_area == 'procesos') ? 'selected' : ''; ?>>Procesos</option>
                                <option value="embarque" <?php echo ($filtro_area == 'embarque') ? 'selected' : ''; ?>>Embarque</option>
                                <option value="maquinados" <?php echo ($filtro_area == 'maquinados') ? 'selected' : ''; ?>>Maquinados</option>
                            </select>
                        </div>
                        
                        <div class="col-12 text-end">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter"></i> Filtrar
                            </button>
                            <a href="admin_evidencias.php" class="btn btn-secondary">
                                <i class="fas fa-undo"></i> Limpiar Filtros
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Paginación Superior -->
            <?php if ($total_paginas > 1): ?>
            <nav aria-label="Navegación de evidencias">
                <ul class="pagination justify-content-center">
                    <!-- Primera página -->
                    <?php if ($pagina_actual > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="<?php echo construir_url(1, $filtro_ot, $filtro_inspector, $filtro_area); ?>">
                            <i class="fas fa-angle-double-left"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <!-- Página anterior -->
                    <?php if ($pagina_actual > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="<?php echo construir_url($pagina_actual - 1, $filtro_ot, $filtro_inspector, $filtro_area); ?>">
                            <i class="fas fa-angle-left"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <!-- Páginas numéricas -->
                    <?php
                    $inicio = max(1, $pagina_actual - 2);
                    $fin = min($total_paginas, $pagina_actual + 2);
                    
                    for ($i = $inicio; $i <= $fin; $i++):
                    ?>
                    <li class="page-item <?php echo ($i == $pagina_actual) ? 'active' : ''; ?>">
                        <a class="page-link" href="<?php echo construir_url($i, $filtro_ot, $filtro_inspector, $filtro_area); ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <!-- Página siguiente -->
                    <?php if ($pagina_actual < $total_paginas): ?>
                    <li class="page-item">
                        <a class="page-link" href="<?php echo construir_url($pagina_actual + 1, $filtro_ot, $filtro_inspector, $filtro_area); ?>">
                            <i class="fas fa-angle-right"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <!-- Última página -->
                    <?php if ($pagina_actual < $total_paginas): ?>
                    <li class="page-item">
                        <a class="page-link" href="<?php echo construir_url($total_paginas, $filtro_ot, $filtro_inspector, $filtro_area); ?>">
                            <i class="fas fa-angle-double-right"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
            
            <!-- Evidencias -->
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">
                        <i class="fas fa-images"></i> Evidencias Fotográficas
                        <span class="badge bg-secondary"><?php echo $total_registros; ?> total</span>
                    </h5>
                    
                    <?php if ($result->num_rows > 0): ?>
                    <div class="row row-cols-1 row-cols-md-3 row-cols-lg-4 g-4" id="evidencias-container">
                        <?php while ($row = $result->fetch_assoc()): ?>
                        <div class="col">
                            <div class="card evidence-card h-100">
                                <?php
                                $badge_class = '';
                                switch ($row['area']) {
                                    case 'procesos':
                                        $badge_class = 'bg-primary';
                                        break;
                                    case 'embarque':
                                        $badge_class = 'bg-success';
                                        break;
                                    case 'maquinados':
                                        $badge_class = 'bg-warning';
                                        break;
                                }
                                ?>
                                <span class="badge <?php echo $badge_class; ?> area-badge">
                                    <?php echo ucfirst(htmlspecialchars($row['area'])); ?>
                                </span>
                                
                                <a href="<?php echo htmlspecialchars($row['ruta_foto']); ?>" 
                                   data-lightbox="evidencias" 
                                   data-title="OT: <?php echo htmlspecialchars($row['numero_ot']); ?> - Área: <?php echo ucfirst(htmlspecialchars($row['area'])); ?> - Inspector: <?php echo htmlspecialchars($row['nombre_inspector']); ?> - Fecha: <?php echo date('d/m/Y H:i', strtotime($row['fecha_subida'])); ?>">
                                    <img data-src="<?php echo htmlspecialchars($row['ruta_foto']); ?>" 
                                         class="evidence-img lazy-load" 
                                         alt="Evidencia OT <?php echo htmlspecialchars($row['numero_ot']); ?>">
                                </a>
                                
                                <div class="card-body">
                                    <h6 class="card-title">
                                        <i class="fas fa-clipboard-list"></i> 
                                        OT: <?php echo htmlspecialchars($row['numero_ot']); ?>
                                    </h6>
                                    <p class="card-text">
                                        <small class="text-muted">
                                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($row['nombre_inspector']); ?><br>
                                            <i class="fas fa-calendar"></i> <?php echo date('d/m/Y H:i', strtotime($row['fecha_subida'])); ?>
                                        </small>
                                    </p>
                                    <?php if (!empty($row['comentario'])): ?>
                                    <p class="card-text">
                                        <small><i class="fas fa-comment"></i> <?php echo nl2br(htmlspecialchars($row['comentario'])); ?></small>
                                    </p>
                                    <?php endif; ?>
                                </div>
                                <div class="card-footer">
                                    <a href="<?php echo construir_url($pagina_actual, $filtro_ot, $filtro_inspector, $filtro_area) . (strpos(construir_url($pagina_actual, $filtro_ot, $filtro_inspector, $filtro_area), '?') !== false ? '&' : '?') . 'eliminar=' . $row['id']; ?>" 
                                       class="btn btn-sm btn-danger" 
                                       onclick="return confirm('¿Está seguro de eliminar esta evidencia? Esta acción no se puede deshacer.');">
                                        <i class="fas fa-trash"></i> Eliminar
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> 
                        No hay evidencias fotográficas con los filtros seleccionados.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Paginación Inferior -->
            <?php if ($total_paginas > 1): ?>
            <nav aria-label="Navegación de evidencias">
                <ul class="pagination justify-content-center">
                    <!-- Primera página -->
                    <?php if ($pagina_actual > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="<?php echo construir_url(1, $filtro_ot, $filtro_inspector, $filtro_area); ?>">
                            <i class="fas fa-angle-double-left"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <!-- Página anterior -->
                    <?php if ($pagina_actual > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="<?php echo construir_url($pagina_actual - 1, $filtro_ot, $filtro_inspector, $filtro_area); ?>">
                            <i class="fas fa-angle-left"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <!-- Páginas numéricas -->
                    <?php
                    $inicio = max(1, $pagina_actual - 2);
                    $fin = min($total_paginas, $pagina_actual + 2);
                    
                    for ($i = $inicio; $i <= $fin; $i++):
                    ?>
                    <li class="page-item <?php echo ($i == $pagina_actual) ? 'active' : ''; ?>">
                        <a class="page-link" href="<?php echo construir_url($i, $filtro_ot, $filtro_inspector, $filtro_area); ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <!-- Página siguiente -->
                    <?php if ($pagina_actual < $total_paginas): ?>
                    <li class="page-item">
                        <a class="page-link" href="<?php echo construir_url($pagina_actual + 1, $filtro_ot, $filtro_inspector, $filtro_area); ?>">
                            <i class="fas fa-angle-right"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <!-- Última página -->
                    <?php if ($pagina_actual < $total_paginas): ?>
                    <li class="page-item">
                        <a class="page-link" href="<?php echo construir_url($total_paginas, $filtro_ot, $filtro_inspector, $filtro_area); ?>">
                            <i class="fas fa-angle-double-right"></i>
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>

    <!-- jQuery requerido para Lightbox -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js"></script>
    <script>
        // Esperar a que jQuery y Lightbox estén completamente cargados
        $(document).ready(function() {
            // Configuración de Lightbox
            if (typeof lightbox !== 'undefined') {
                lightbox.option({
                    'resizeDuration': 200,
                    'wrapAround': true,
                    'albumLabel': "Imagen %1 de %2",
                    'disableScrolling': false,
                    'fadeDuration': 300,
                    'imageFadeDuration': 300
                });
            }
        });
        
        
        // Lazy loading de imágenes para mejor rendimiento
        $(document).ready(function() {
            const lazyImages = document.querySelectorAll('.lazy-load');
            
            if ('IntersectionObserver' in window) {
                let imageObserver = new IntersectionObserver(function(entries, observer) {
                    entries.forEach(function(entry) {
                        if (entry.isIntersecting) {
                            let image = entry.target;
                            image.src = image.dataset.src;
                            image.classList.remove('lazy-load');
                            imageObserver.unobserve(image);
                            
                            // Una vez cargada la imagen, actualizar lightbox si es necesario
                            image.onload = function() {
                                if (typeof lightbox !== 'undefined' && lightbox.updateImageList) {
                                    lightbox.updateImageList();
                                }
                            };
                        }
                    });
                }, {
                    rootMargin: '50px'
                });

                lazyImages.forEach(function(image) {
                    imageObserver.observe(image);
                });
            } else {
                // Fallback para navegadores que no soportan IntersectionObserver
                lazyImages.forEach(function(image) {
                    image.src = image.dataset.src;
                });
            }
        });
        
        // Confirmar eliminación con más detalles
        function confirmarEliminacion(ot, inspector) {
            return confirm(`¿Está seguro de eliminar esta evidencia?\n\nOT: ${ot}\nInspector: ${inspector}\n\nEsta acción no se puede deshacer.`);
        }
        
        
        // Mostrar loading al cambiar de página
        $(document).ready(function() {
            $('.page-link, .btn[type="submit"]').on('click', function() {
                // Mostrar indicador de carga
                const container = $('#evidencias-container');
                if (container.length) {
                    container.html('<div class="loading-placeholder"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Cargando...</span></div></div>');
                }
            });
        });
    </script>
</body>
</html>