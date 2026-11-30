<?php
/**
 * ==============================================================================
 * Archivo: adopcion.php
 * Descripción: Módulo completo de Adopción Responsable (Catálogo, Solicitudes y Gestión)
 * Proyecto: Guardian Go 24/7
 * Autores: Leydi Tatiana Herrera y Thomas Cortés (Ficha 3186631)
 * ==============================================================================
 */

// Comprueba si el estado de la sesión actual no ha sido inicializado previamente.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Obtiene de forma segura el ID del usuario actual usando la estructura unificada de sesión.
$id_usuario = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['id_usuario'] ?? $_SESSION['id'] ?? null;

// Verifica si el usuario ha iniciado sesión correctamente; de lo contrario, redirige al login.
if (empty($id_usuario)) {
    header("Location: login.php");
    exit();
}

// Requiere e incluye el archivo de conexión centralizado a la base de datos.
require_once __DIR__ . '/../config/conexion.php';

// Inicializamos las variables de mensajes para evitar avisos en pantalla
$error = '';
$mensaje = '';

// Inicia un bloque try-catch para capturar posibles excepciones con PDO.
try {
    $db = Conexion::obtenerConexion();

    // Garantiza que la tabla `postulacion_adopcion` exista en la BD.
    $db->exec("CREATE TABLE IF NOT EXISTS `postulacion_adopcion` (
      `id_postulacion` INT(11) NOT NULL AUTO_INCREMENT,
      `id_mascota` INT(11) NOT NULL,
      `id_usuario_adoptante` INT(11) NOT NULL,
      `motivo` TEXT NOT NULL,
      `estado` VARCHAR(50) NOT NULL DEFAULT 'Pendiente',
      `fecha_postulacion` DATETIME NOT NULL,
      PRIMARY KEY (`id_postulacion`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;");

    // 1. Registro de una nueva mascota en adopción
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'registrar_mascota') {
        $nombre = trim($_POST['nombre'] ?? '');
        $edad = trim($_POST['edad'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $estado = 'Disponible';
        $foto = null;

        if (isset($_FILES['foto_mascota']) && $_FILES['foto_mascota']['error'] === UPLOAD_ERR_OK) {
            $carpeta_subidas = __DIR__ . '/../subidas/';
            if (!file_exists($carpeta_subidas)) {
                mkdir($carpeta_subidas, 0777, true);
            }
            $nombre_archivo = time() . '_' . basename($_FILES['foto_mascota']['name']);
            if (move_uploaded_file($_FILES['foto_mascota']['tmp_name'], $carpeta_subidas . $nombre_archivo)) {
                $foto = 'subidas/' . $nombre_archivo;
            }
        }

        if (!empty($nombre) && !empty($descripcion)) {
            $sql_ins = "INSERT INTO mascota_adopcion (id_usuario_publica, nombre, edad, descripcion, estado, fecha_publicacion, foto) VALUES (?, ?, ?, ?, ?, NOW(), ?)";
            $stmt_ins = $db->prepare($sql_ins);
            $stmt_ins->execute([$id_usuario, $nombre, $edad, $descripcion, $estado, $foto]);
            
            header("Location: adopcion.php?msg=" . urlencode("¡Mascota publicada en adopción con éxito!"));
            exit();
        } else {
            header("Location: adopcion.php?err=" . urlencode("Por favor completa el nombre y la descripción de la mascota."));
            exit();
        }
    }

    // 2. Registro de postulación por parte de un usuario (Rol Adoptante)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'solicitar_adopcion') {
        $id_mascota = $_POST['id_mascota'] ?? null;
        $motivo = trim($_POST['motivo'] ?? '');

        if ($id_mascota && !empty($motivo)) {
            $sql_post = "INSERT INTO postulacion_adopcion (id_mascota, id_usuario_adoptante, motivo, estado, fecha_postulacion) VALUES (?, ?, ?, 'Pendiente', NOW())";
            $stmt_post = $db->prepare($sql_post);
            $stmt_post->execute([$id_mascota, $id_usuario, $motivo]);
            
            header("Location: adopcion.php?msg=" . urlencode("¡Te has postulado para adoptar la mascota exitosamente!"));
            exit();
        } else {
            header("Location: adopcion.php?err=" . urlencode("Debes escribir un motivo para enviar tu postulación."));
            exit();
        }
    }

    // 3. Gestión de estado de la postulación (Aceptar / Rechazar)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'gestionar_solicitud') {
        $id_postulacion = $_POST['id_postulacion'] ?? null;
        $nuevo_estado = $_POST['nuevo_estado'] ?? null;

        if ($id_postulacion && $nuevo_estado) {
            // Validamos mediante seguridad adicional que la postulación corresponda a una mascota del usuario logueado
            $sql_val = "SELECT p.id_postulacion FROM postulacion_adopcion p 
                        JOIN mascota_adopcion m ON p.id_mascota = m.id_mascota 
                        WHERE p.id_postulacion = ? AND m.id_usuario_publica = ?";
            $stmt_val = $db->prepare($sql_val);
            $stmt_val->execute([$id_postulacion, $id_usuario]);
            
            if ($stmt_val->fetch()) {
                $sql_est = "UPDATE postulacion_adopcion SET estado = ? WHERE id_postulacion = ?";
                $stmt_est = $db->prepare($sql_est);
                $stmt_est->execute([$nuevo_estado, $id_postulacion]);
                
                header("Location: adopcion.php?msg=" . urlencode("¡Estado de la solicitud actualizado correctamente!"));
                exit();
            } else {
                header("Location: adopcion.php?err=" . urlencode("No tienes permisos para gestionar esta solicitud."));
                exit();
            }
        }
    }

    // --- CONSULTAS DE DATOS ---
    
    // Consulta del catálogo general de mascotas disponibles
    $sql_mascotas = "SELECT m.*, u.nombre AS dueno, u.telefono 
                     FROM mascota_adopcion m 
                     JOIN usuario u ON m.id_usuario_publica = u.id_usuario 
                     ORDER BY m.id_mascota DESC";
    $mascotas = $db->query($sql_mascotas)->fetchAll(PDO::FETCH_ASSOC);

    // Consulta estricta de solicitudes recibidas SOLO para las mascotas publicadas por el usuario actual
    $sql_recibidas = "SELECT p.*, m.nombre AS nombre_mascota, u.nombre AS nombre_adoptante, u.telefono AS tel_adoptante, u.correo AS email_adoptante, u.id_usuario AS id_adoptante
                      FROM postulacion_adopcion p
                      JOIN mascota_adopcion m ON p.id_mascota = m.id_mascota
                      JOIN usuario u ON p.id_usuario_adoptante = u.id_usuario
                      WHERE m.id_usuario_publica = ?
                      ORDER BY p.id_postulacion DESC";
    $stmt_recibidas = $db->prepare($sql_recibidas);
    $stmt_recibidas->execute([$id_usuario]);
    $solicitudes_recibidas = $stmt_recibidas->fetchAll(PDO::FETCH_ASSOC);

    // Consulta de las postulaciones realizadas por el usuario actual (Rol Adoptante)
    $sql_mis_post = "SELECT p.*, m.nombre AS nombre_mascota, m.id_usuario_publica AS id_dueño_mascota, u.nombre AS nombre_dueño, u.telefono AS tel_dueño
                     FROM postulacion_adopcion p
                     JOIN mascota_adopcion m ON p.id_mascota = m.id_mascota
                     JOIN usuario u ON m.id_usuario_publica = u.id_usuario
                     WHERE p.id_usuario_adoptante = ?
                     ORDER BY p.id_postulacion DESC";
    $stmt_mis_post = $db->prepare($sql_mis_post);
    $stmt_mis_post->execute([$id_usuario]);
    $mis_postulaciones = $stmt_mis_post->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = "Error en la base de datos: " . $e->getMessage();
}

// Captura segura de mensajes enviados por URL
$mensaje = $_GET['msg'] ?? '';
$error = $_GET['err'] ?? $error;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Módulo de Adopción Responsable - Guardian Go 24/7</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/estilos.css?v=82.0">
    <style>
        main.contenido-panel { margin-top: 120px; }
        .modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; }
        .modal-content { background: #FFF; padding: 30px; border-radius: 12px; width: 100%; max-width: 500px; box-sizing: border-box; }
        .tabla-gestion { width: 100%; border-collapse: collapse; background: #FFF; border-radius: 8px; overflow: hidden; margin-bottom: 30px; border: 1px solid #EAEAEA; }
        .tabla-gestion th { background: #EAF4EE; color: #1B3A2B; padding: 12px 15px; text-align: left; font-size: 0.85rem; font-weight: 700; }
        .tabla-gestion td { padding: 12px 15px; border-top: 1px solid #F0F0F0; font-size: 0.85rem; color: #333; vertical-align: middle; }
    </style>
</head>
<body style="background-color: #FAF8F5; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; display: flex; flex-direction: column; min-height: 100vh;">

    <?php 
    if (file_exists('header.php')) { 
        include 'header.php'; 
    } 
    ?>

    <main class="contenido-panel" style="flex: 1; max-width: 1100px; margin-left: auto; margin-right: auto; margin-bottom: 40px; padding: 0 20px; width: 100%; box-sizing: border-box;">
        
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 15px;">
            <div>
                <h2 style="color: #1B3A2B; margin: 0 0 5px 0; font-size: 2rem; font-weight: 700;">Módulo de Adopción Responsable</h2>
                <p style="color: #666; font-size: 0.95rem; margin: 0;">Publica mascotas para dar en adopción o postúlate para brindar un nuevo hogar.</p>
            </div>
            <button onclick="document.getElementById('modalRegistrar').style.display='flex'" style="background: #2D6A4F; color: #FFF; border: none; padding: 12px 20px; border-radius: 8px; font-weight: 700; cursor: pointer;">
                + Dar en Adopción / Publicar
            </button>
        </div>

        <?php if (!empty($mensaje)): ?>
            <div style="background: #D8F3DC; color: #1B3A2B; padding: 15px; border-radius: 8px; text-align: center; margin-bottom: 20px; font-weight: 600;"><?= htmlspecialchars($mensaje) ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div style="background: #F8D7DA; color: #721C24; padding: 15px; border-radius: 8px; text-align: center; margin-bottom: 20px;"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- SECCIÓN 1: Catálogo de Mascotas Buscando Hogar -->
        <h3 style="color: #1B3A2B; margin-bottom: 15px; font-size: 1.3rem;">Mascotas Buscando Hogar (Rol Adoptante)</h3>
        
        <?php if (empty($mascotas)): ?>
            <p style="color: #777; background: #FFF; padding: 20px; border-radius: 8px; text-align: center; border: 1px solid #EAEAEA;">No hay mascotas buscando hogar actualmente.</p>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; margin-bottom: 40px;">
                <?php foreach ($mascotas as $m): ?>
                    <div style="background: #FFF; border-radius: 12px; border: 1px solid #EAEAEA; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.03); display: flex; flex-direction: column;">
                        <div style="height: 180px; background: #EEE; overflow: hidden; position: relative;">
                            <?php 
                            $foto_db = trim($m['foto'] ?? '');
                            $url_imagen = '';
                            if (!empty($foto_db)) {
                                if (strpos($foto_db, '/') === false && strpos($foto_db, '\\') === false) {
                                    $foto_db = 'subidas/' . $foto_db;
                                }
                                $limpia = ltrim($foto_db, '/');
                                if (file_exists(__DIR__ . '/../' . $limpia)) {
                                    $url_imagen = '../' . $limpia;
                                } elseif (file_exists(__DIR__ . '/' . $limpia)) {
                                    $url_imagen = $limpia;
                                } elseif (file_exists(__DIR__ . '/../subidas/' . basename($limpia))) {
                                    $url_imagen = '../subidas/' . basename($limpia);
                                } elseif (file_exists(__DIR__ . '/../img/' . basename($limpia))) {
                                    $url_imagen = '../img/' . basename($limpia);
                                } else {
                                    $url_imagen = '../' . $limpia;
                                }
                            }
                            ?>
                            
                            <?php if (!empty($foto_db)): ?>
                                <img src="<?= htmlspecialchars($url_imagen) ?>" alt="Mascota" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.onerror=null; this.src='../img/default.png';">
                            <?php else: ?>
                                <div style="display: flex; align-items: center; justify-content: center; height: 100%; font-size: 2.5rem;">🐾</div>
                            <?php endif; ?>

                            <span style="position: absolute; top: 10px; right: 10px; background: <?= $m['estado'] === 'Disponible' ? '#2D6A4F' : '#D90429' ?>; color: #FFF; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700;">
                                <?= htmlspecialchars($m['estado']) ?>
                            </span>
                        </div>
                        
                        <div style="padding: 20px; display: flex; flex-direction: column; flex: 1;">
                            <h4 style="margin: 0 0 5px 0; color: #1B3A2B; font-size: 1.2rem;"><?= htmlspecialchars($m['nombre']) ?> <span style="font-size: 0.85rem; color: #666; font-weight: normal;">(<?= htmlspecialchars($m['edad']) ?>)</span></h4>
                            <p style="color: #555; font-size: 0.9rem; margin: 0 0 10px 0; flex: 1;"><?= htmlspecialchars($m['descripcion']) ?></p>
                            
                            <div style="font-size: 0.85rem; color: #444; margin-bottom: 15px; border-top: 1px solid #F0F0F0; padding-top: 10px;">
                                <b>Publicado por:</b> <?= htmlspecialchars($m['dueno']) ?><br>
                                <b>Contacto:</b> <?= htmlspecialchars($m['telefono'] ?? 'No disponible') ?>
                            </div>

                            <?php if ($m['id_usuario_publica'] != $id_usuario && $m['estado'] === 'Disponible'): ?>
                                <button onclick="abrirModalPostulacion(<?= $m['id_mascota'] ?>, '<?= htmlspecialchars($m['nombre'], ENT_QUOTES) ?>')" style="background: #D4A373; color: #FFF; border: none; padding: 10px; border-radius: 8px; font-weight: 700; cursor: pointer; font-size: 0.85rem; width: 100%;">
                                    Solicitar Adopción
                                </button>
                            <?php elseif ($m['id_usuario_publica'] == $id_usuario): ?>
                                <span style="text-align: center; color: #2D6A4F; font-size: 0.8rem; font-weight: bold;">(Tu propia publicación)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- SECCIÓN 2: Solicitudes Recibidas (Filtrado estricto por dueño de mascota actual) -->
        <h3 style="color: #1B3A2B; margin-bottom: 15px; font-size: 1.3rem;">Solicitudes Recibidas para tus Mascotas Dadas en Adopción</h3>
        <div style="background: #FFF; border-radius: 12px; padding: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.03); margin-bottom: 40px; border: 1px solid #EAEAEA;">
            <?php if (empty($solicitudes_recibidas)): ?>
                <p style="color: #777; text-align: center; margin: 10px 0;">No has recibido solicitudes de adopción para tus mascotas todavía.</p>
            <?php else: ?>
                <table class="tabla-gestion">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Mascota</th>
                            <th>Motivo y Adoptante</th>
                            <th>Estado</th>
                            <th>Acciones y Comunicación</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($solicitudes_recibidas as $sr): ?>
                            <tr>
                                <td><b>#<?= htmlspecialchars($sr['id_postulacion']) ?></b></td>
                                <td><b><?= htmlspecialchars($sr['nombre_mascota']) ?></b></td>
                                <td>
                                    <b>Adoptante:</b> <?= htmlspecialchars($sr['nombre_adoptante']) ?><br>
                                    <b>Motivo:</b> <?= htmlspecialchars($sr['motivo']) ?><br>
                                    <span style="color: #666; font-size: 0.75rem;">Tel: <?= htmlspecialchars($sr['tel_adoptante'] ?? 'N/D') ?></span>
                                </td>
                                <td>
                                    <?php 
                                    $bg = '#FFF3CD'; $col = '#856404';
                                    if ($sr['estado'] === 'Aceptada') { $bg = '#D8F3DC'; $col = '#2D6A4F'; }
                                    elseif ($sr['estado'] === 'Rechazada') { $bg = '#F8D7DA'; $col = '#721C24'; }
                                    ?>
                                    <span style="background: <?= $bg ?>; color: <?= $col ?>; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700;">
                                        <?= htmlspecialchars($sr['estado']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 5px; flex-wrap: wrap; align-items: center;">
                                        <form action="adopcion.php" method="POST" style="display:inline;">
                                            <input type="hidden" name="accion" value="gestionar_solicitud">
                                            <input type="hidden" name="id_postulacion" value="<?= $sr['id_postulacion'] ?>">
                                            <button type="submit" name="nuevo_estado" value="Aceptada" style="background: #2D6A4F; color: #FFF; border: none; padding: 5px 10px; border-radius: 5px; font-weight: 700; cursor: pointer; font-size: 0.75rem;">Aceptar</button>
                                            <button type="submit" name="nuevo_estado" value="Rechazada" style="background: #D90429; color: #FFF; border: none; padding: 5px 10px; border-radius: 5px; font-weight: 700; cursor: pointer; font-size: 0.75rem;">Rechazar</button>
                                        </form>
                                        <a href="mensajeria.php?destinatario=<?= $sr['id_adoptante'] ?>&asunto=<?= urlencode('Sobre tu postulación para adoptar a ' . $sr['nombre_mascota']) ?>" style="background: #1B3A2B; color: #FFF; text-decoration: none; padding: 5px 10px; border-radius: 5px; font-weight: 700; font-size: 0.75rem; display: inline-block;">
                                            💬 Contactar
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- SECCIÓN 3: Mis Postulaciones -->
        <h3 style="color: #1B3A2B; margin-bottom: 15px; font-size: 1.3rem;">Mis Postulaciones (Rol Adoptante)</h3>
        <div style="background: #FFF; border-radius: 12px; padding: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.03); margin-bottom: 40px; border: 1px solid #EAEAEA;">
            <?php if (empty($mis_postulaciones)): ?>
                <p style="color: #777; text-align: center; margin: 10px 0;">No te has postulado para adoptar ninguna mascota todavía.</p>
            <?php else: ?>
                <table class="tabla-gestion">
                    <thead>
                        <tr>
                            <th>ID Solicitud</th>
                            <th>Mascota</th>
                            <th>Motivo Registrado</th>
                            <th>Estado</th>
                            <th>Comunicación</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($mis_postulaciones as $mp): ?>
                            <tr>
                                <td><b>#<?= htmlspecialchars($mp['id_postulacion']) ?></b></td>
                                <td><b><?= htmlspecialchars($mp['nombre_mascota']) ?></b></td>
                                <td><?= htmlspecialchars($mp['motivo']) ?></td>
                                <td>
                                    <?php 
                                    $bg = '#FFF3CD'; $col = '#856404';
                                    if ($mp['estado'] === 'Aceptada') { $bg = '#D8F3DC'; $col = '#2D6A4F'; }
                                    elseif ($mp['estado'] === 'Rechazada') { $bg = '#F8D7DA'; $col = '#721C24'; }
                                    ?>
                                    <span style="background: <?= $bg ?>; color: <?= $col ?>; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700;">
                                        <?= htmlspecialchars($mp['estado']) ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="mensajeria.php?destinatario=<?= $mp['id_dueño_mascota'] ?>&asunto=<?= urlencode('Consulta sobre mi postulación para ' . $mp['nombre_mascota']) ?>" style="background: #1B3A2B; color: #FFF; text-decoration: none; padding: 6px 12px; border-radius: 6px; font-weight: 700; font-size: 0.75rem; display: inline-block;">
                                        💬 Contactar Dueño
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

    </main>

    <!-- Ventana Modal: Registrar Mascota -->
    <div id="modalRegistrar" class="modal">
        <div class="modal-content">
            <h3 style="margin-top: 0; color: #1B3A2B;">Publicar Mascota en Adopción</h3>
            <form action="adopcion.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="accion" value="registrar_mascota">
                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: 700; font-size: 0.85rem; color: #1B3A2B; margin-bottom: 5px;">Nombre de la Mascota</label>
                    <input type="text" name="nombre" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #DDD; box-sizing: border-box;">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: 700; font-size: 0.85rem; color: #1B3A2B; margin-bottom: 5px;">Edad</label>
                    <input type="text" name="edad" placeholder="Ej. 2 años" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #DDD; box-sizing: border-box;">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: 700; font-size: 0.85rem; color: #1B3A2B; margin-bottom: 5px;">Descripción</label>
                    <textarea name="descripcion" rows="3" required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #DDD; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif;"></textarea>
                </div>
                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-weight: 700; font-size: 0.85rem; color: #1B3A2B; margin-bottom: 5px;">Fotografía</label>
                    <input type="file" name="foto_mascota" accept="image/*" style="font-size: 0.85rem;">
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" style="flex: 1; background: #2D6A4F; color: #FFF; border: none; padding: 10px; border-radius: 8px; font-weight: 700; cursor: pointer;">Publicar</button>
                    <button type="button" onclick="document.getElementById('modalRegistrar').style.display='none'" style="background: #CCC; color: #333; border: none; padding: 10px; border-radius: 8px; font-weight: 700; cursor: pointer;">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Ventana Modal: Solicitar Adopción -->
    <div id="modalPostulacion" class="modal">
        <div class="modal-content">
            <h3 style="margin-top: 0; color: #1B3A2B;" id="tituloModalPostulacion">Solicitar Adopción</h3>
            <form action="adopcion.php" method="POST">
                <input type="hidden" name="accion" value="solicitar_adopcion">
                <input type="hidden" name="id_mascota" id="inputIdMascota">
                <div style="margin-bottom: 15px;">
                    <label style="display: block; font-weight: 700; font-size: 0.85rem; color: #1B3A2B; margin-bottom: 5px;">Motivo (¿Por qué deseas adoptarla?)</label>
                    <textarea name="motivo" rows="4" placeholder="Ej. Cuento con espacio adecuado..." required style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #DDD; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif;"></textarea>
                </div>
                <div style="display: flex; gap: 10px;">
                    <button type="submit" style="flex: 1; background: #2D6A4F; color: #FFF; border: none; padding: 10px; border-radius: 8px; font-weight: 700; cursor: pointer;">Enviar Solicitud</button>
                    <button type="button" onclick="document.getElementById('modalPostulacion').style.display='none'" style="background: #CCC; color: #333; border: none; padding: 10px; border-radius: 8px; font-weight: 700; cursor: pointer;">Cancelar / Cerrar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function abrirModalPostulacion(idMascota, nombreMascota) {
            document.getElementById('inputIdMascota').value = idMascota;
            document.getElementById('tituloModalPostulacion').innerText = 'Solicitar Adopción: ' + nombreMascota;
            document.getElementById('modalPostulacion').style.display = 'flex';
        }
    </script>

    <footer style="background: #1B3A2B; color: #FFF; text-align: center; padding: 18px; width: 100%; box-sizing: border-box; margin-top: auto;">
        <p style="margin: 0; font-size: 0.85rem; color: #D8F3DC;">
            © 2026 Guardian Go 24/7. Thomas Cortes y Tatiana Herrera Ficha 3186631
        </p>
    </footer>

</body>
</html>