<?php
require_once 'config.php';

// Verificar si es administrador
if (!esAdmin()) {
    header("Location: admin_login.php");
    exit;
}

$mensaje = '';
$tipo_mensaje = '';

// Eliminar inspector
if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    
    // Verificar si hay evidencias asociadas a este inspector
    $query = "SELECT COUNT(*) as total FROM evidencias WHERE id_inspector = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $total_evidencias = $result->fetch_assoc()['total'];
    
    if ($total_evidencias > 0) {
        $mensaje = "No se puede eliminar el inspector porque tiene evidencias asociadas";
        $tipo_mensaje = "danger";
    } else {
        $query = "DELETE FROM inspectores WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $mensaje = "Inspector eliminado con éxito";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al eliminar el inspector";
            $tipo_mensaje = "danger";
        }
    }
}

// Añadir nuevo inspector
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion']) && $_POST['accion'] == 'agregar') {
    $nombre = limpiarDato($conn, $_POST['nombre']);
    
    $query = "INSERT INTO inspectores (nombre) VALUES (?)";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $nombre);
    
    if ($stmt->execute()) {
        $mensaje = "Inspector añadido con éxito";
        $tipo_mensaje = "success";
    } else {
        $mensaje = "Error al añadir el inspector";
        $tipo_mensaje = "danger";
    }
}

// Editar inspector
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion']) && $_POST['accion'] == 'editar') {
    $id = intval($_POST['id']);
    $nombre = limpiarDato($conn, $_POST['nombre']);
    
    $query = "UPDATE inspectores SET nombre = ? WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("si", $nombre, $id);
    
    if ($stmt->execute()) {
        $mensaje = "Inspector actualizado con éxito";
        $tipo_mensaje = "success";
    } else {
        $mensaje = "Error al actualizar el inspector";
        $tipo_mensaje = "danger";
    }
}

// Obtener todos los inspectores
$query = "SELECT i.*, (SELECT COUNT(*) FROM evidencias WHERE id_inspector = i.id) as total_evidencias FROM inspectores i ORDER BY i.nombre";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrar Inspectores</title>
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
            max-width: 800px;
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
                <h1>Administrar Inspectores</h1>
                <div>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAgregar">
                        <i class="fas fa-plus"></i> Nuevo Inspector
                    </button>
                    <a href="admin_panel.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Volver
                    </a>
                </div>
            </div>
            
            <?php if ($mensaje): ?>
            <div class="alert alert-<?php echo $tipo_mensaje; ?>" role="alert">
                <?php echo $mensaje; ?>
            </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Inspectores</h5>
                    
                    <?php if ($result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Fecha Registro</th>
                                    <th>Evidencias</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['nombre']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($row['fecha_registro'])); ?></td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo $row['total_evidencias']; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-info btn-action" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#modalEditar"
                                                data-id="<?php echo $row['id']; ?>"
                                                data-nombre="<?php echo htmlspecialchars($row['nombre']); ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <?php if ($row['total_evidencias'] == 0): ?>
                                        <a href="?eliminar=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger btn-action" 
                                           onclick="return confirm('¿Está seguro de eliminar este inspector?');" title="Eliminar">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <?php else: ?>
                                        <button type="button" class="btn btn-sm btn-danger btn-action" disabled title="No se puede eliminar porque tiene evidencias">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-info">
                        No hay inspectores registrados.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal Agregar -->
    <div class="modal fade" id="modalAgregar" tabindex="-1" aria-labelledby="modalAgregarLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalAgregarLabel">Nuevo Inspector</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="">
                    <div class="modal-body">
                        <input type="hidden" name="accion" value="agregar">
                        
                        <div class="mb-3">
                            <label for="nombre" class="form-label">Nombre del Inspector</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal Editar -->
    <div class="modal fade" id="modalEditar" tabindex="-1" aria-labelledby="modalEditarLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEditarLabel">Editar Inspector</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="">
                    <div class="modal-body">
                        <input type="hidden" name="accion" value="editar">
                        <input type="hidden" name="id" id="edit_id">
                        
                        <div class="mb-3">
                            <label for="edit_nombre" class="form-label">Nombre del Inspector</label>
                            <input type="text" class="form-control" id="edit_nombre" name="nombre" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Actualizar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Script para cargar datos en el modal de edición
        document.addEventListener('DOMContentLoaded', function() {
            const modalEditar = document.getElementById('modalEditar');
            if (modalEditar) {
                modalEditar.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    const id = button.getAttribute('data-id');
                    const nombre = button.getAttribute('data-nombre');
                    
                    const modalId = modalEditar.querySelector('#edit_id');
                    const modalNombre = modalEditar.querySelector('#edit_nombre');
                    
                    modalId.value = id;
                    modalNombre.value = nombre;
                });
            }
        });
    </script>
</body>
</html>