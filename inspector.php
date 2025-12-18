<?php
require_once 'config.php';

$mensaje = '';
$tipo_mensaje = '';

// Procesar el formulario de subida de evidencias
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $id_inspector = isset($_POST['inspector']) ? intval($_POST['inspector']) : 0;
    $id_ot = isset($_POST['ot']) ? intval($_POST['ot']) : 0;
    $area = isset($_POST['area']) ? $_POST['area'] : '';
    $comentario = isset($_POST['comentario']) ? limpiarDato($conn, $_POST['comentario']) : '';
    
    // Validar datos
    if ($id_inspector <= 0 || $id_ot <= 0 || empty($area)) {
        $mensaje = "Por favor, complete todos los campos obligatorios";
        $tipo_mensaje = "danger";
    } else {
        // Verificar si se subieron archivos
        if (isset($_FILES['fotos']) && !empty($_FILES['fotos']['name'][0])) {
            $total_archivos = count($_FILES['fotos']['name']);
            $archivos_subidos = 0;
            $errores = [];
            
            // Procesar cada archivo
            for ($i = 0; $i < $total_archivos; $i++) {
                // Obtener información del archivo actual
                $archivo_nombre = $_FILES['fotos']['name'][$i];
                $archivo_tipo = $_FILES['fotos']['type'][$i];
                $archivo_temp = $_FILES['fotos']['tmp_name'][$i];
                $archivo_error = $_FILES['fotos']['error'][$i];
                $archivo_size = $_FILES['fotos']['size'][$i];
                
                // Verificar el tipo de archivo
                $extensiones_permitidas = array('jpg', 'jpeg', 'png');
                $archivo_extension = strtolower(pathinfo($archivo_nombre, PATHINFO_EXTENSION));
                
                if (!in_array($archivo_extension, $extensiones_permitidas)) {
                    $errores[] = "Archivo '$archivo_nombre': Tipo no permitido. Solo se permiten: " . implode(', ', $extensiones_permitidas);
                    continue;
                } else if ($archivo_size > 10 * 1024 * 1024) { // 10 MB máximo
                    $errores[] = "Archivo '$archivo_nombre': Demasiado grande. Máximo 10 MB.";
                    continue;
                } else if ($archivo_error !== 0) {
                    $errores[] = "Archivo '$archivo_nombre': Error al subir el archivo (código: $archivo_error).";
                    continue;
                }
                
                // Crear carpeta de uploads si no existe
                $carpeta_upload = getRutaImagenes();
                if (!file_exists($carpeta_upload)) {
                    mkdir($carpeta_upload, 0777, true);
                }
                
                // Generar nombre único para el archivo
                $nombre_unico = 'ot_' . $id_ot . '_' . date('YmdHis') . '_' . uniqid() . '.' . $archivo_extension;
                $ruta_destino = $carpeta_upload . $nombre_unico;
                
                // Mover el archivo subido a la carpeta de destino
                if (move_uploaded_file($archivo_temp, $ruta_destino)) {
                    // Guardar información en la base de datos
                    $query = "INSERT INTO evidencias (id_ot, id_inspector, area, ruta_foto, nombre_original, comentario) 
                              VALUES (?, ?, ?, ?, ?, ?)";
                    $stmt = $conn->prepare($query);
                    $stmt->bind_param("iissss", $id_ot, $id_inspector, $area, $ruta_destino, $archivo_nombre, $comentario);
                    
                    if ($stmt->execute()) {
                        $archivos_subidos++;
                    } else {
                        $errores[] = "Archivo '$archivo_nombre': Error al guardar en la base de datos: " . $stmt->error;
                        // Eliminar la imagen subida en caso de error
                        if (file_exists($ruta_destino)) {
                            unlink($ruta_destino);
                        }
                    }
                } else {
                    $errores[] = "Archivo '$archivo_nombre': Error al mover el archivo al destino.";
                }
            }
            
            // Mostrar resultado final
            if ($archivos_subidos > 0) {
                $mensaje = "Se subieron $archivos_subidos evidencia(s) fotográfica(s) correctamente";
                if (!empty($errores)) {
                    $mensaje .= ", pero algunos archivos tuvieron errores: " . implode("; ", $errores);
                    $tipo_mensaje = "warning";
                } else {
                    $tipo_mensaje = "success";
                }
            } else {
                $mensaje = "Error al subir las evidencias: " . implode("; ", $errores);
                $tipo_mensaje = "danger";
            }
        } else {
            $mensaje = "Debe seleccionar al menos una imagen";
            $tipo_mensaje = "danger";
        }
    }
}

// Obtener todos los inspectores
$query_inspector = "SELECT id, nombre FROM inspectores ORDER BY nombre";
$result_inspector = $conn->query($query_inspector);

// Obtener todas las órdenes de trabajo activas
$query_ot = "SELECT id, numero_ot, descripcion FROM ordenes_trabajo WHERE estado = 'activa' ORDER BY numero_ot";
$result_ot = $conn->query($query_ot);

// No cargar las últimas evidencias inicialmente - se cargarán mediante AJAX cuando se seleccione un inspector
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inspector - Subir Evidencias</title>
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
        .inspector-container {
            max-width: 600px;
            margin: 0 auto;
        }
        .card {
            margin-bottom: 20px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .preview-container {
            margin: 15px 0;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
        }
        .preview-item {
            position: relative;
            width: 150px;
            height: 150px;
            border-radius: 5px;
            overflow: hidden;
        }
        .preview-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .remove-preview {
            position: absolute;
            top: 5px;
            right: 5px;
            background: rgba(0,0,0,0.6);
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .camera-button {
            display: block;
            width: 100%;
            padding: 10px;
            background-color: #f8f9fa;
            border: 2px dashed #ccc;
            border-radius: 5px;
            text-align: center;
            margin-bottom: 10px;
            cursor: pointer;
        }
        .camera-icon {
            font-size: 2.5rem;
            color: #6c757d;
        }
        .recent-uploads {
            margin-top: 30px;
        }
        .recent-img {
            width: 100%;
            height: 100px;
            object-fit: cover;
            border-radius: 5px;
        }
        .photo-counter {
            margin-top: 5px;
            font-size: 0.9rem;
            color: #6c757d;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo-container">
            <!-- Espacio para el logo -->
            <img src="logo.png" alt="Logo de la Empresa" class="img-fluid">
        </div>
        
        <div class="inspector-container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1>Subir Evidencias</h1>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Volver
                </a>
            </div>
            
            <?php if ($mensaje): ?>
            <div class="alert alert-<?php echo $tipo_mensaje; ?>" role="alert">
                <?php echo $mensaje; ?>
            </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-body">
                    <form method="post" action="" enctype="multipart/form-data" id="evidenceForm">
                        <div class="mb-3">
                            <label for="inspector" class="form-label">Inspector</label>
                            <select class="form-select" id="inspector" name="inspector" required>
                                <option value="">Seleccione inspector</option>
                                <?php while ($row_inspector = $result_inspector->fetch_assoc()): ?>
                                <option value="<?php echo $row_inspector['id']; ?>"><?php echo htmlspecialchars($row_inspector['nombre']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="ot" class="form-label">Orden de Trabajo</label>
                            <select class="form-select" id="ot" name="ot" required>
                                <option value="">Seleccione orden de trabajo</option>
                                <?php while ($row_ot = $result_ot->fetch_assoc()): ?>
                                <option value="<?php echo $row_ot['id']; ?>"><?php echo htmlspecialchars($row_ot['numero_ot']); ?> - <?php echo htmlspecialchars($row_ot['descripcion']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Área</label>
                            <div class="d-flex gap-2">
                                <div class="form-check flex-grow-1">
                                    <input class="form-check-input" type="radio" name="area" id="area_procesos" value="procesos" required>
                                    <label class="form-check-label" for="area_procesos">
                                        Procesos
                                    </label>
                                </div>
                                <div class="form-check flex-grow-1">
                                    <input class="form-check-input" type="radio" name="area" id="area_embarque" value="embarque">
                                    <label class="form-check-label" for="area_embarque">
                                        Embarque/Pintura
                                    </label>
                                </div>
                                <div class="form-check flex-grow-1">
                                    <input class="form-check-input" type="radio" name="area" id="area_maquinados" value="maquinados">
                                    <label class="form-check-label" for="area_maquinados">
                                        Maquinados
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="fotos" class="form-label">Evidencias Fotográficas</label>
                            <label for="fotos" class="camera-button" id="cameraButton">
                                <div>
                                    <i class="fas fa-camera camera-icon mb-2"></i>
                                    <p>Tomar fotos o seleccionar de galería</p>
                                    <div class="photo-counter" id="photoCounter">No hay fotos seleccionadas</div>
                                </div>
                            </label>
                            <input type="file" class="form-control d-none" id="fotos" name="fotos[]" accept="image/*" multiple>
                            
                            <div class="preview-container" id="previewContainer">
                                <!-- Aquí se mostrarán las vistas previas de las imágenes -->
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="comentario" class="form-label">Comentario (opcional)</label>
                            <textarea class="form-control" id="comentario" name="comentario" rows="2"></textarea>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary" id="submitButton">
                                <i class="fas fa-upload me-2"></i>Subir Evidencias
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Últimas evidencias subidas -->
            <div class="card recent-uploads" id="recentUploadsCard" style="display: none;">
                <div class="card-body">
                    <h5 class="card-title">Últimas evidencias subidas por este inspector</h5>
                    <div class="row row-cols-3 g-2" id="recentUploadsContainer">
                        <!-- Las evidencias se cargarán aquí mediante AJAX -->
                    </div>
                </div>
            </div>
            
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const fileInput = document.getElementById('fotos');
            const previewContainer = document.getElementById('previewContainer');
            const photoCounter = document.getElementById('photoCounter');
            const submitButton = document.getElementById('submitButton');
            const inspectorSelect = document.getElementById('inspector');
            const recentUploadsCard = document.getElementById('recentUploadsCard');
            const recentUploadsContainer = document.getElementById('recentUploadsContainer');
            const maxFiles = 10; // Establece un límite razonable de archivos
            let selectedFiles = []; // Para mantener un seguimiento de los archivos seleccionados
            
            // Actualizar contador de fotos
            function updatePhotoCounter() {
                const count = selectedFiles.length;
                if (count === 0) {
                    photoCounter.textContent = "No hay fotos seleccionadas";
                    submitButton.disabled = true;
                } else {
                    photoCounter.textContent = count + " foto" + (count > 1 ? "s" : "") + " seleccionada" + (count > 1 ? "s" : "");
                    submitButton.disabled = false;
                }
            }
            
            // Inicializar botón como deshabilitado
            submitButton.disabled = true;
            
            // Evento para cargar las últimas evidencias al seleccionar un inspector
            inspectorSelect.addEventListener('change', function() {
                const inspectorId = this.value;
                
                if (inspectorId) {
                    // Hacer petición AJAX para obtener las últimas evidencias del inspector
                    fetch('get_evidencias_inspector.php?id_inspector=' + inspectorId)
                        .then(response => {
                            if (!response.ok) {
                                throw new Error('Error en la respuesta del servidor');
                            }
                            return response.json();
                        })
                        .catch(error => {
                            console.error('Error al parsear JSON:', error);
                            // Intentar obtener el texto de la respuesta para debug
                            return { error: true, message: 'Error al procesar la respuesta del servidor' };
                        })
                        .then(data => {
                            // Limpiar el contenedor
                            recentUploadsContainer.innerHTML = '';
                            
                            // Verificar si hay un error en la respuesta
                            if (data.error) {
                                console.error('Error del servidor:', data.message);
                                recentUploadsCard.style.display = 'none';
                                return;
                            }
                            
                            // Si hay evidencias, mostrarlas
                            if (data && data.length > 0) {
                                data.forEach(evidencia => {
                                    const col = document.createElement('div');
                                    col.className = 'col';
                                    
                                    col.innerHTML = `
                                        <div class="card h-100">
                                            <img src="${evidencia.ruta_foto}" class="recent-img" alt="Evidencia reciente">
                                            <div class="card-body p-2">
                                                <small>OT: ${evidencia.numero_ot}</small>
                                            </div>
                                        </div>
                                    `;
                                    
                                    recentUploadsContainer.appendChild(col);
                                });
                                
                                // Mostrar la tarjeta
                                recentUploadsCard.style.display = 'block';
                            } else {
                                // No hay evidencias, ocultar la tarjeta
                                recentUploadsCard.style.display = 'none';
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            recentUploadsCard.style.display = 'none';
                        });
                } else {
                    // Si no hay inspector seleccionado, ocultar la tarjeta
                    recentUploadsCard.style.display = 'none';
                }
            });
            
            fileInput.addEventListener('change', function() {
                const files = Array.from(this.files);
                
                if (files.length > 0) {
                    // Verificar límite de archivos
                    if (selectedFiles.length + files.length > maxFiles) {
                        alert(`No puede seleccionar más de ${maxFiles} archivos.`);
                        return;
                    }
                    
                    // Procesar cada archivo seleccionado
                    files.forEach(file => {
                        // Añadir a la lista de archivos seleccionados
                        selectedFiles.push(file);
                        
                        // Crear elemento de vista previa
                        const previewItem = document.createElement('div');
                        previewItem.className = 'preview-item';
                        
                        // Crear imagen de vista previa
                        const img = document.createElement('img');
                        img.file = file;
                        previewItem.appendChild(img);
                        
                        // Botón para eliminar la vista previa
                        const removeBtn = document.createElement('div');
                        removeBtn.className = 'remove-preview';
                        removeBtn.innerHTML = '<i class="fas fa-times"></i>';
                        removeBtn.addEventListener('click', function() {
                            // Eliminar este archivo de los seleccionados
                            const index = selectedFiles.indexOf(file);
                            if (index > -1) {
                                selectedFiles.splice(index, 1);
                            }
                            // Eliminar la vista previa
                            previewItem.remove();
                            // Actualizar contador
                            updatePhotoCounter();
                            
                            // Re-crear un nuevo input file para reflejar los cambios
                            updateFileInput();
                        });
                        previewItem.appendChild(removeBtn);
                        
                        // Añadir al contenedor
                        previewContainer.appendChild(previewItem);
                        
                        // Leer y mostrar la imagen
                        const reader = new FileReader();
                        reader.onload = (function(aImg) { 
                            return function(e) { 
                                aImg.src = e.target.result; 
                            }; 
                        })(img);
                        reader.readAsDataURL(file);
                    });
                    
                    // Actualizar contador
                    updatePhotoCounter();
                }
            });
            
            // Función para actualizar el input file con los archivos seleccionados
            function updateFileInput() {
                // Crear un nuevo DataTransfer
                const dataTransfer = new DataTransfer();
                
                // Agregar todos los archivos seleccionados al DataTransfer
                selectedFiles.forEach(file => {
                    dataTransfer.items.add(file);
                });
                
                // Asignar la nueva lista de archivos al input
                fileInput.files = dataTransfer.files;
            }
        });
    </script>
</body>
</html>