<?php
require_once 'config.php';

$error = '';

// Verificar si ya está autenticado como admin
if (esAdmin()) {
    header("Location: admin_panel.php");
    exit;
}

// Procesar el formulario
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    
    // Validar la contraseña (no almacenada en la BD, sino fija)
    if ($password === "qualitymasterkey25") {
        $_SESSION['es_admin'] = true;
        header("Location: admin_panel.php");
        exit;
    } else {
        $error = "Contraseña incorrecta";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Administrador</title>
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
        .login-form {
            max-width: 400px;
            margin: 0 auto;
        }
        .card {
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .btn-back {
            margin-top: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo-container">
            <!-- Espacio para el logo -->
            <img src="logo.png" alt="Logo de la Empresa" class="img-fluid">
        </div>
        
        <div class="login-form">
            <div class="card">
                <div class="card-body">
                    <h2 class="card-title text-center mb-4">Acceso Administrador</h2>
                    
                    <?php if ($error): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php echo $error; ?>
                    </div>
                    <?php endif; ?>
                    
                    <form method="post" action="">
                        <div class="mb-3">
                            <label for="password" class="form-label">Contraseña</label>
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-lock"></i>
                                </span>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-sign-in-alt me-2"></i>Ingresar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="text-center">
                <a href="index.php" class="btn btn-outline-secondary btn-back">
                    <i class="fas fa-arrow-left me-2"></i>Volver
                </a>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>