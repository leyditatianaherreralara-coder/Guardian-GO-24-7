<?php
/**
 * ==============================================================================
 * Archivo: mi_perfil.php
 * Descripción: Panel unificado del cuidador con redirección PRG para evitar reenvíos.
 * Proyecto: Guardian Go 24/7
 * Autores: Leydi Tatiana Herrera y Thomas Cortés (Ficha 3186631)
 * ==============================================================================
 */

// 1. Iniciar la sesión de PHP de manera segura si aún no está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start(); // Inicia la sesión global del navegador
}

// 2. Validación unificada de sesión y restricción de rol: solo los cuidadores gestionan perfil y hoja de vida aquí
$id_usuario = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['id_usuario'] ?? $_SESSION['id'] ?? null;
$rol_raw    = $_SESSION['usuario']['rol'] ?? $_SESSION['rol_usuario'] ?? $_SESSION['rol'] ?? '';
$rol_norm   = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], mb_strtolower(trim($rol_raw), 'UTF-8'));

// Si no hay sesión activa, redirige al login
if (empty($id_usuario)) {
    header("Location: login.php"); // Redirige al login si no hay sesión activa
    exit(); // Detiene la ejecución del script
}

// Si un anfitrión accede por URL, lo redirige a su propio panel
if ($rol_norm !== 'cuidador') {
    header("Location: panel_anfitrion.php");
    exit();
}

// 3. Importar el archivo de conexión a la base de datos
require_once __DIR__ . '/../config/conexion.php'; // Incluye el archivo de conexión PDO

// Inicializar variables de control
$error = "";   // Almacena mensajes de error si ocurren

try {
    // 5. Instanciar la conexión PDO
    $db = Conexion::obtenerConexion(); // Obtiene la instancia de la base de datos

    // 6. Procesar el formulario al enviar por el método POST
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $experiencia  = trim($_POST['experiencia'] ?? ''); // Limpia espacios del campo experiencia
        $hoja_de_vida = trim($_POST['hoja_de_vida'] ?? ''); // Limpia espacios del campo texto HV
        $telefono     = trim($_POST['telefono'] ?? '');     // Limpia espacios del teléfono
        
        $foto_perfil = null; // Inicializa variable para el nombre de la foto
        $archivo_pdf = null; // Inicializa variable para el nombre del PDF
        
        // 7. Asegurar que la carpeta 'uploads' exista en el servidor
        $carpeta_uploads = __DIR__ . '/../uploads/'; // Ruta absoluta al directorio de subidas
        if (!file_exists($carpeta_uploads)) {
            mkdir($carpeta_uploads, 0777, true); // Crea la carpeta con permisos totales si no existe
        }

        // 8. Procesar la subida de la foto de perfil (Imagen)
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $nombre_foto = 'foto_' . time() . '_' . basename($_FILES['foto']['name']); // Genera nombre único
            $ruta_foto = $carpeta_uploads . $nombre_foto; // Ruta completa destino de la foto
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $ruta_foto)) {
                $foto_perfil = $nombre_foto; // Guarda el nombre si se mueve con éxito
            }
        }

        // 9. Procesar la subida del documento de Hoja de Vida en PDF
        if (isset($_FILES['archivo_pdf']) && $_FILES['archivo_pdf']['error'] === UPLOAD_ERR_OK) {
            $extension = strtolower(pathinfo($_FILES['archivo_pdf']['name'], PATHINFO_EXTENSION)); // Obtiene extensión
            if ($extension === 'pdf') {
                $nombre_pdf = 'cv_' . time() . '_' . basename($_FILES['archivo_pdf']['name']); // Genera nombre único PDF
                $ruta_pdf = $carpeta_uploads . $nombre_pdf; // Ruta completa destino del PDF
                if (move_uploaded_file($_FILES['archivo_pdf']['tmp_name'], $ruta_pdf)) {
                    $archivo_pdf = $nombre_pdf; // Guarda el nombre si se mueve con éxito
                }
            } else {
                $error = "El formato de la hoja de vida debe ser obligatoriamente un archivo PDF."; // Error si no es PDF
            }
        }

        // 10. Actualizar en la base de datos según los archivos que se hayan cargado
        if (empty($error)) {
            if ($foto_perfil && $archivo_pdf) {
                $sql = "UPDATE usuario SET telefono = ?, experiencia = ?, hoja_de_vida = ?, foto = ?, archivo_pdf = ? WHERE id_usuario = ?";
                $stmt = $db->prepare($sql);
                $stmt->execute([$telefono, $experiencia, $hoja_de_vida, $foto_perfil, $archivo_pdf, $id_usuario]);
            } elseif ($foto_perfil) {
                $sql = "UPDATE usuario SET telefono = ?, experiencia = ?, hoja_de_vida = ?, foto = ? WHERE id_usuario = ?";
                $stmt = $db->prepare($sql);
                $stmt->execute([$telefono, $experiencia, $hoja_de_vida, $foto_perfil, $id_usuario]);
            } elseif ($archivo_pdf) {
                $sql = "UPDATE usuario SET telefono = ?, experiencia = ?, hoja_de_vida = ?, archivo_pdf = ? WHERE id_usuario = ?";
                $stmt = $db->prepare($sql);
                $stmt->execute([$telefono, $experiencia, $hoja_de_vida, $archivo_pdf, $id_usuario]);
            } else {
                $sql = "UPDATE usuario SET telefono = ?, experiencia = ?, hoja_de_vida = ? WHERE id_usuario = ?";
                $stmt = $db->prepare($sql);
                $stmt->execute([$telefono, $experiencia, $hoja_de_vida, $id_usuario]);
            }
            
            // PATRÓN PRG (Post-Redirect-Get): Redirige para limpiar el POST y evitar la alerta del navegador
            $_SESSION['mensaje_exito'] = "¡Tu perfil y documentos se han actualizado con éxito!";
            header("Location: mi_perfil.php");
            exit();
        }
    }

    // 11. Recuperar mensaje de éxito de la sesión (si existe) y limpiarlo
    $mensaje = $_SESSION['mensaje_exito'] ?? "";
    unset($_SESSION['mensaje_exito']);

    // 12. Consultar los datos actuales del usuario en la base de datos
    $sql_user = "SELECT * FROM usuario WHERE id_usuario = ?";
    $stmt_user = $db->prepare($sql_user);
    $stmt_user->execute([$id_usuario]);
    $usuario = $stmt_user->fetch(PDO::FETCH_ASSOC); // Recupera los datos como array asociativo

} catch (PDOException $e) {
    $error = "Error en la base de datos: " . $e->getMessage(); // Captura errores de PDO
}

// Determinar si estamos en modo edición o visualización mediante la URL (?modo=editar)
$modo_editar = isset($_GET['modo']) && $_GET['modo'] === 'editar';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Perfil y Hoja de Vida - Guardian Go 24/7</title>
    <!-- Importación de fuente tipográfica Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Hoja de estilos principal del proyecto -->
    <link rel="stylesheet" href="../css/estilos.css?v=63.0">
    <style>
        main.contenido-panel { margin-top: 120px; } /* Ajuste de margen superior para el contenido */
    </style>
</head>
<body style="background-color: #FAF8F5; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; display: flex; flex-direction: column; min-height: 100vh;">

    <!-- Incluir la cabecera unificada del sistema si existe -->
    <?php if (file_exists('header.php')) { include 'header.php'; } ?>

    <!-- Contenedor principal de la vista -->
    <main class="contenido-panel" style="flex: 1; max-width: 800px; margin-left: auto; margin-right: auto; margin-bottom: 40px; padding: 0 20px; width: 100%; box-sizing: border-box;">
        
        <!-- Encabezado de la sección -->
        <div style="text-align: center; margin-bottom: 30px;">
            <h2 style="color: #1B3A2B; margin: 0 0 10px 0; font-size: 2rem; font-weight: 700;">
                Mi Perfil y Hoja de Vida
            </h2>
            <p style="color: #666; font-size: 0.95rem; margin: 0;">
                <?= $modo_editar ? 'Modifica tu información y actualiza tus documentos oficiales.' : 'Consulta el resumen de tu perfil profesional en Guardian Go 24/7.' ?>
            </p>
        </div>

        <!-- Bloque para mostrar mensajes de éxito -->
        <?php if (!empty($mensaje)): ?>
            <div style="background: #D8F3DC; color: #1B3A2B; padding: 15px; border-radius: 8px; text-align: center; margin-bottom: 20px; font-weight: 600;">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <!-- Bloque para mostrar mensajes de error -->
        <?php if (!empty($error)): ?>
            <div style="background: #F8D7DA; color: #721C24; padding: 15px; border-radius: 8px; text-align: center; margin-bottom: 20px;">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Condicional para alternar entre Vista de Perfil y Formulario de Edición -->
        <?php if (!$modo_editar): ?>
            
            <!-- ========================================== -->
            <!-- VISTA DE PERFIL (Tarjeta limpia y moderna) -->
            <!-- ========================================== -->
            <div style="background: #FFFFFF; padding: 30px; border-radius: 12px; border: 1px solid #EAEAEA; box-shadow: 0 4px 10px rgba(0,0,0,0.03);">
                
                <!-- Cabecera de la tarjeta con foto y nombre -->
                <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 25px; border-bottom: 1px solid #EAEAEA; padding-bottom: 20px;">
                    <div style="width: 90px; height: 90px; border-radius: 50%; background: #D8F3DC; display: flex; align-items: center; justify-content: center; overflow: hidden; border: 2px solid #2D6A4F; flex-shrink: 0;">
                        <?php if (!empty($usuario['foto'])): ?>
                            <img src="../uploads/<?= htmlspecialchars($usuario['foto']) ?>" alt="Foto" style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <span style="font-size: 2rem;">👤</span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <h3 style="margin: 0 0 5px 0; color: #1B3A2B; font-size: 1.5rem; font-weight: 700;">
                            <?= htmlspecialchars(($usuario['nombre'] ?? '') . ' ' . ($usuario['apellido'] ?? '')) ?>
                        </h3>
                        <p style="margin: 0; color: #2D6A4F; font-weight: 600; font-size: 0.95rem;">Cuidador Verificado 🛡️</p>
                    </div>
                </div>

                <!-- Tarjetas de información detallada -->
                <div style="display: grid; grid-template-columns: 1fr; gap: 20px; margin-bottom: 25px;">
                    
                    <!-- Teléfono -->
                    <div style="background: #FAF8F5; padding: 15px; border-radius: 8px; border: 1px solid #EAEAEA;">
                        <span style="display: block; font-size: 0.8rem; color: #666; font-weight: 600; text-transform: uppercase; margin-bottom: 4px;">Teléfono de Contacto</span>
                        <span style="color: #1B3A2B; font-size: 1rem; font-weight: 600;"><?= !empty($usuario['telefono']) ? htmlspecialchars($usuario['telefono']) : '<em style="color: #999;">No registrado</em>' ?></span>
                    </div>

                    <!-- Experiencia Laboral -->
                    <div style="background: #FAF8F5; padding: 15px; border-radius: 8px; border: 1px solid #EAEAEA;">
                        <span style="display: block; font-size: 0.8rem; color: #666; font-weight: 600; text-transform: uppercase; margin-bottom: 4px;">Experiencia Laboral</span>
                        <p style="color: #333; font-size: 0.95rem; margin: 0; line-height: 1.5; white-space: pre-line;"><?= !empty($usuario['experiencia']) ? htmlspecialchars($usuario['experiencia']) : '<em style="color: #999;">Sin descripción agregada</em>' ?></p>
                    </div>

                    <!-- Formación y Habilidades -->
                    <div style="background: #FAF8F5; padding: 15px; border-radius: 8px; border: 1px solid #EAEAEA;">
                        <span style="display: block; font-size: 0.8rem; color: #666; font-weight: 600; text-transform: uppercase; margin-bottom: 4px;">Formación y Habilidades</span>
                        <p style="color: #333; font-size: 0.95rem; margin: 0; line-height: 1.5; white-space: pre-line;"><?= !empty($usuario['hoja_de_vida']) ? htmlspecialchars($usuario['hoja_de_vida']) : '<em style="color: #999;">Sin información agregada</em>' ?></p>
                    </div>

                    <!-- Documento PDF -->
                    <div style="background: #FAF8F5; padding: 15px; border-radius: 8px; border: 1px solid #EAEAEA; display: flex; align-items: center; justify-content: space-between;">
                        <div>
                            <span style="display: block; font-size: 0.8rem; color: #666; font-weight: 600; text-transform: uppercase; margin-bottom: 4px;">Documento PDF Oficial</span>
                            <span style="color: #1B3A2B; font-size: 0.95rem; font-weight: 600;">
                                <?php if (!empty($usuario['archivo_pdf'])): ?>
                                    📁 Hoja de vida cargada correctamente
                                <?php else: ?>
                                    <em style="color: #999;">Ningún archivo PDF adjunto</em>
                                <?php endif; ?>
                            </span>
                        </div>
                        <?php if (!empty($usuario['archivo_pdf'])): ?>
                            <a href="../uploads/<?= htmlspecialchars($usuario['archivo_pdf']) ?>" target="_blank" style="background: #2D6A4F; color: #FFF; padding: 8px 15px; border-radius: 6px; text-decoration: none; font-size: 0.85rem; font-weight: 700;">Ver PDF</a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Botón para activar el Modo Edición -->
                <a href="mi_perfil.php?modo=editar" style="display: block; text-align: center; background: #2D6A4F; color: #FFF; text-decoration: none; padding: 12px 25px; border-radius: 8px; font-weight: 700; font-size: 1rem;">
                    ✏️ Editar mi Perfil
                </a>

            </div>

        <?php else: ?>

            <!-- ========================================== -->
            <!-- FORMULARIO DE EDICIÓN                      -->
            <!-- ========================================== -->
            <form action="mi_perfil.php" method="POST" enctype="multipart/form-data" style="background: #FFFFFF; padding: 30px; border-radius: 12px; border: 1px solid #EAEAEA; box-shadow: 0 4px 10px rgba(0,0,0,0.03);">
                
                <!-- Campo de carga de Foto de Perfil -->
                <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 25px; border-bottom: 1px solid #EAEAEA; padding-bottom: 20px;">
                    <div style="width: 80px; height: 80px; border-radius: 50%; background: #D8F3DC; display: flex; align-items: center; justify-content: center; overflow: hidden; border: 2px solid #2D6A4F; flex-shrink: 0;">
                        <?php if (!empty($usuario['foto'])): ?>
                            <img src="../uploads/<?= htmlspecialchars($usuario['foto']) ?>" alt="Foto" style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <span style="font-size: 1.8rem;">👤</span>
                        <?php endif; ?>
                    </div>
                    <div>
                        <label style="display: block; font-weight: 700; color: #1B3A2B; margin-bottom: 5px;">Foto de Perfil</label>
                        <input type="file" name="foto" accept="image/*" style="font-size: 0.85rem; color: #555;">
                        <p style="font-size: 0.75rem; color: #888; margin: 4px 0 0 0;">Formatos permitidos: JPG, PNG.</p>
                    </div>
                </div>

                <!-- Campo de Nombre Completo (Solo lectura) -->
                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-weight: 700; color: #1B3A2B; margin-bottom: 8px; font-size: 0.9rem;">Nombre Completo</label>
                    <input type="text" value="<?= htmlspecialchars(($usuario['nombre'] ?? '') . ' ' . ($usuario['apellido'] ?? '')) ?>" disabled style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #DDD; background: #F4F1EA; color: #555; box-sizing: border-box;">
                </div>

                <!-- Campo de Teléfono de Contacto -->
                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-weight: 700; color: #1B3A2B; margin-bottom: 8px; font-size: 0.9rem;">Teléfono de Contacto</label>
                    <input type="text" name="telefono" value="<?= htmlspecialchars($usuario['telefono'] ?? '') ?>" placeholder="Ej: 3001234567" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #DDD; box-sizing: border-box;">
                </div>

                <!-- Campo de Experiencia Laboral -->
                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-weight: 700; color: #1B3A2B; margin-bottom: 8px; font-size: 0.9rem;">Experiencia Laboral</label>
                    <textarea name="experiencia" rows="4" placeholder="Describe tu experiencia..." style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #DDD; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif;"><?= htmlspecialchars($usuario['experiencia'] ?? '') ?></textarea>
                </div>

                <!-- Campo de Formación y Habilidades (Texto) -->
                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-weight: 700; color: #1B3A2B; margin-bottom: 8px; font-size: 0.9rem;">Formación y Habilidades (Texto)</label>
                    <textarea name="hoja_de_vida" rows="4" placeholder="Estudios SENA, cursos, habilidades..." style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #DDD; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif;"><?= htmlspecialchars($usuario['hoja_de_vida'] ?? '') ?></textarea>
                </div>

                <!-- Campo para Adjuntar Archivo PDF -->
                <div style="margin-bottom: 25px; background: #FAF8F5; padding: 15px; border-radius: 8px; border: 1px dashed #2D6A4F;">
                    <label style="display: block; font-weight: 700; color: #1B3A2B; margin-bottom: 5px; font-size: 0.9rem;">Adjuntar Hoja de Vida (Documento PDF)</label>
                    <input type="file" name="archivo_pdf" accept="application/pdf" style="font-size: 0.85rem; color: #555;">
                    <p style="font-size: 0.75rem; color: #666; margin: 5px 0 0 0;">
                        <?php if (!empty($usuario['archivo_pdf'])): ?>
                            📁 Archivo actual cargado: <a href="../uploads/<?= htmlspecialchars($usuario['archivo_pdf']) ?>" target="_blank" style="color: #2D6A4F; font-weight: 700;">Ver PDF actual</a>
                        <?php else: ?>
                            Sube tu hoja de vida en formato PDF (máximo recomendado: 5MB).
                        <?php endif; ?>
                    </p>
                </div>

                <!-- Botones de Acción del Formulario -->
                <div style="display: flex; gap: 10px;">
                    <button type="submit" style="background: #2D6A4F; color: #FFF; border: none; padding: 12px 25px; border-radius: 8px; font-weight: 700; cursor: pointer; flex: 1; font-size: 1rem;">
                        Guardar Cambios
                    </button>
                    <a href="mi_perfil.php" style="background: #EAEAEA; color: #333; text-decoration: none; padding: 12px 25px; border-radius: 8px; font-weight: 700; text-align: center; box-sizing: border-box; display: inline-flex; align-items: center; justify-content: center;">
                        Cancelar
                    </a>
                </div>
            </form>

        <?php endif; ?>

    </main>

    <!-- Pie de página corporativo -->
    <footer style="background: #1B3A2B; color: #FFF; text-align: center; padding: 18px; width: 100%; box-sizing: border-box; margin-top: auto;">
        <p style="margin: 0; font-size: 0.85rem; color: #D8F3DC;">
            © 2026 Guardian Go 24/7. Thomas Cortes y Tatiana Herrera Ficha 3186631
        </p>
    </footer>

</body>
</html>