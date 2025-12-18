<?php
require_once 'config.php';

// Verificar si es administrador
if (!esAdmin()) {
    header("Location: admin_login.php");
    exit;
}

$mensaje = '';
$tipo_mensaje = '';

// Eliminar orden de trabajo
if (isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    
    // Verificar si hay evidencias para esta OT
    $query = "SELECT COUNT(*) as total FROM evidencias WHERE id_ot = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $total_evidencias = $result->fetch_assoc()['total'];
    
    if ($total_evidencias > 0) {
        $mensaje = "No se puede eliminar la orden de trabajo porque tiene evidencias asociadas";
        $tipo_mensaje = "danger";
    } else {
        $query = "DELETE FROM ordenes_trabajo WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            $mensaje = "Orden de trabajo eliminada con éxito";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al eliminar la orden de trabajo";
            $tipo_mensaje = "danger";
        }
    }
}

// Añadir nueva orden de trabajo
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion']) && $_POST['accion'] == 'agregar') {
    $numero_ot = limpiarDato($conn, $_POST['numero_ot']);
    $descripcion = limpiarDato($conn, $_POST['descripcion']);
    $estado = limpiarDato($conn, $_POST['estado']);
    
    // Verificar que no exista ya una OT con el mismo número
    $query = "SELECT COUNT(*) as total FROM ordenes_trabajo WHERE numero_ot = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $numero_ot);
    $stmt->execute();
    $result = $stmt->get_result();
    $total = $result->fetch_assoc()['total'];
    
    if ($total > 0) {
        $mensaje = "Ya existe una orden de trabajo con este número";
        $tipo_mensaje = "danger";
    } else {
        $query = "INSERT INTO ordenes_trabajo (numero_ot, descripcion, estado) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sss", $numero_ot, $descripcion, $estado);
        
        if ($stmt->execute()) {
            $mensaje = "Orden de trabajo añadida con éxito";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al añadir la orden de trabajo";
            $tipo_mensaje = "danger";
        }
    }
}

// Editar orden de trabajo
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['accion']) && $_POST['accion'] == 'editar') {
    $id = intval($_POST['id']);
    $numero_ot = limpiarDato($conn, $_POST['numero_ot']);
    $descripcion = limpiarDato($conn, $_POST['descripcion']);
    $estado = limpiarDato($conn, $_POST['estado']);
    
    // Verificar que no exista ya una OT con el mismo número (excluyendo la actual)
    $query = "SELECT COUNT(*) as total FROM ordenes_trabajo WHERE numero_ot = ? AND id != ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("si", $numero_ot, $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $total = $result->fetch_assoc()['total'];
    
    if ($total > 0) {
        $mensaje = "Ya existe otra orden de trabajo con este número";
        $tipo_mensaje = "danger";
    } else {
        $query = "UPDATE ordenes_trabajo SET numero_ot = ?, descripcion = ?, estado = ? WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sssi", $numero_ot, $descripcion, $estado, $id);
        
        if ($stmt->execute()) {
            $mensaje = "Orden de trabajo actualizada con éxito";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al actualizar la orden de trabajo";
            $tipo_mensaje = "danger";
        }
    }
}

// Obtener todas las órdenes de trabajo
$query = "SELECT * FROM ordenes_trabajo ORDER BY fecha_creacion DESC";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrar Órdenes de Trabajo</title>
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
        .table-responsive {
            overflow-x: auto;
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
                <h1>Administrar Órdenes de Trabajo</h1>
                <div>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalAgregar">
                        <i class="fas fa-plus"></i> Nueva OT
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
                    <h5 class="card-title">Órdenes de Trabajo</h5>
                    
                    <?php if ($result->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Número OT</th>
                                    <th>Descripción</th>
                                    <th>Estado</th>
                                    <th>Fecha Creación</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['numero_ot']); ?></td>
                                    <td><?php echo htmlspecialchars($row['descripcion']); ?></td>
                                    <td>
                                        <?php 
                                        $badge_class = '';
                                        switch ($row['estado']) {
                                            case 'activa':
                                                $badge_class = 'bg-success';
                                                break;
                                            case 'completada':
                                                $badge_class = 'bg-primary';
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
                                    <td><?php echo date('d/m/Y H:i', strtotime($row['fecha_creacion'])); ?></td>
                                    <td>
                                        <button type="button" class="btn btn-sm btn-info btn-action" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#modalEditar"
                                                data-id="<?php echo $row['id']; ?>"
                                                data-numero-ot="<?php echo htmlspecialchars($row['numero_ot']); ?>"
                                                data-descripcion="<?php echo htmlspecialchars($row['descripcion']); ?>"
                                                data-estado="<?php echo $row['estado']; ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="admin_evidencias.php?ot=<?php echo $row['id']; ?>" class="btn btn-sm btn-secondary btn-action" title="Ver evidencias">
                                            <i class="fas fa-images"></i>
                                        </a>
                                        <a href="?eliminar=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger btn-action" 
                                           onclick="return confirm('¿Está seguro de eliminar esta orden de trabajo?');" title="Eliminar">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-info">
                        No hay órdenes de trabajo registradas.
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
                    <h5 class="modal-title" id="modalAgregarLabel">Nueva Orden de Trabajo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="">
                    <div class="modal-body">
                        <input type="hidden" name="accion" value="agregar">
                        
                        <div class="mb-3">
                            <label for="numero_ot" class="form-label">Número de OT</label>
                            <input type="text" class="form-control" id="numero_ot" name="numero_ot" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="descripcion" class="form-label">Descripción</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="3"></textarea>
                            </div>
                        
                        <div class="mb-3">
                            <label for="estado" class="form-label">Estado</label>
                            <select class="form-select" id="estado" name="estado" required>
                                <option value="activa">Activa</option>
                                <option value="completada">Completada</option>
                                <option value="cancelada">Cancelada</option>
                            </select>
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
                    <h5 class="modal-title" id="modalEditarLabel">Editar Orden de Trabajo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="">
                    <div class="modal-body">
                        <input type="hidden" name="accion" value="editar">
                        <input type="hidden" name="id" id="edit_id">
                        
                        <div class="mb-3">
                            <label for="edit_numero_ot" class="form-label">Número de OT</label>
                            <input type="text" class="form-control" id="edit_numero_ot" name="numero_ot" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_descripcion" class="form-label">Descripción</label>
                            <textarea class="form-control" id="edit_descripcion" name="descripcion" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="edit_estado" class="form-label">Estado</label>
                            <select class="form-select" id="edit_estado" name="estado" required>
                                <option value="activa">Activa</option>
                                <option value="completada">Completada</option>
                                <option value="cancelada">Cancelada</option>
                            </select>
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
                    const numeroOt = button.getAttribute('data-numero-ot');
                    const descripcion = button.getAttribute('data-descripcion');
                    const estado = button.getAttribute('data-estado');
                    
                    const modalId = modalEditar.querySelector('#edit_id');
                    const modalNumeroOt = modalEditar.querySelector('#edit_numero_ot');
                    const modalDescripcion = modalEditar.querySelector('#edit_descripcion');
                    const modalEstado = modalEditar.querySelector('#edit_estado');
                    
                    modalId.value = id;
                    modalNumeroOt.value = numeroOt;
                    modalDescripcion.value = descripcion;
                    modalEstado.value = estado;
                });
            }
        });
    </script>
</body>
</html>