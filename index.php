<?php
require_once 'config.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Evidencias Fotográficas</title>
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
        .card {
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .btn-lg {
            padding: 15px 20px;
            font-size: 1.2rem;
        }
        .main-menu {
            max-width: 500px;
            margin: 0 auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo-container">
            <!-- Espacio para el logo -->
            <img src="logo.png" alt="Logo de la Empresa" class="img-fluid">
        </div>
        
        <div class="row main-menu">
            <div class="col-12">
                <div class="card">
                    <div class="card-body text-center">
                        <h1 class="card-title">Sistema de Evidencias Fotográficas</h1>
                        <p class="card-text">Seleccione modo de acceso:</p>
                        
                        <div class="d-grid gap-3 col-12 mx-auto">
                            <a href="admin_login.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-user-shield me-2"></i>Administrador
                            </a>
                            <a href="inspector.php" class="btn btn-success btn-lg">
                                <i class="fas fa-camera me-2"></i>Inspector
                            </a>
                            <a href="inspector_ver.php" class="btn btn-success btn-lg">
                                <i class="fas fa-camera me-2"></i>Ver evidencias cargadas por inspector
                            </a>
                            <a href="http://192.168.1.134:5214/web/DefectosQ" class="btn btn-success btn-lg">
                                <i class="fas fa-screwdriver"></i> Entrar al sistema de defectos
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>