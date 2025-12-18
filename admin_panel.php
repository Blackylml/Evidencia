<?php
require_once 'config.php';

// Verificar si es administrador
if (!esAdmin()) {
    header("Location: admin_login.php");
    exit;
}

// Cerrar sesión
if (isset($_GET['logout']) && $_GET['logout'] == 1) {
    session_destroy();
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Administrador</title>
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
        .admin-menu {
            max-width: 800px;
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
        .btn-admin {
            padding: 15px;
            margin-bottom: 15px;
            text-align: left;
        }
        .btn-admin i {
            font-size: 1.5rem;
            margin-right: 10px;
            width: 30px;
            text-align: center;
        }
        .btn-danger-soft {
            background-color: #f8d7da;
            border-color: #f5c2c7;
            color: #842029;
        }
        .btn-danger-soft:hover {
            background-color: #f5c2c7;
            border-color: #f5c2c7;
            color: #842029;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo-container">
            <!-- Espacio para el logo -->
            <img src="logo.png" alt="Logo de la Empresa" class="img-fluid">
        </div>
        
        <div class="admin-menu">
            <div class="admin-header">
                <h1>Panel de Administrador</h1>
                <a href="?logout=1" class="btn btn-danger btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a>
            </div>
            
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Gestión del Sistema</h5>
                            <div class="d-grid gap-2">
                                <a href="admin_ordenes.php" class="btn btn-primary btn-admin">
                                    <i class="fas fa-clipboard-list"></i> Administrar Órdenes de Trabajo
                                </a>
                                <a href="admin_inspectores.php" class="btn btn-success btn-admin">
                                    <i class="fas fa-user-hard-hat"></i> Administrar Inspectores
                                </a>
                                <a href="admin_evidencias.php" class="btn btn-info btn-admin">
                                    <i class="fas fa-images"></i> Ver Todas las Evidencias
                                </a>
                                <a href="admin_depuracion.php" class="btn btn-danger-soft btn-admin">
                                    <i class="fas fa-trash-restore"></i> Depuración de Evidencias
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Resumen</h5>
                            <div class="row text-center">
                                <?php
                                // Obtener estadísticas básicas
                                $stats = [
                                    'ots' => $conn->query("SELECT COUNT(*) as total FROM ordenes_trabajo")->fetch_assoc()['total'],
                                    'inspectores' => $conn->query("SELECT COUNT(*) as total FROM inspectores")->fetch_assoc()['total'],
                                    'evidencias' => $conn->query("SELECT COUNT(*) as total FROM evidencias")->fetch_assoc()['total']
                                ];
                                
                                // Calcular el tamaño total de las evidencias
                                $total_size = 0;
                                $query_evidencias = "SELECT ruta_foto FROM evidencias";
                                $result_evidencias = $conn->query($query_evidencias);
                                
                                while ($row = $result_evidencias->fetch_assoc()) {
                                    if (file_exists($row['ruta_foto'])) {
                                        $total_size += filesize($row['ruta_foto']);
                                    }
                                }
                                
                                // Convertir bytes a MB
                                $stats['size'] = round($total_size / (1024 * 1024), 2);
                                ?>
                                <div class="col-md-3">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <h3><?php echo $stats['ots']; ?></h3>
                                            <p>Órdenes de Trabajo</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <h3><?php echo $stats['inspectores']; ?></h3>
                                            <p>Inspectores</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <h3><?php echo $stats['evidencias']; ?></h3>
                                            <p>Evidencias</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <h3><?php echo number_format($stats['size'], 2); ?> MB</h3>
                                            <p>Espacio Utilizado</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>