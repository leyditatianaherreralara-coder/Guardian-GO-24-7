<?php
/**
 * Módulo de Cuidadores y Postulaciones - Guardian Go 24/7
 * Ubicación: views/cuidadores.php
 * Autores: Leydi Tatiana Herrera y Thomas Cortés (Ficha 3186631)
 *
 * Este script maneja dos vistas lógicas según el rol del usuario:
 * - Si es Anfitrión: Permite visualizar la lista completa de cuidadores postulados y sus hojas de vida.
 * - Si es Cuidador/Usuario: Permite completar o actualizar su perfil profesional, tarifa y adjuntar hoja de vida en PDF.
 */

// Activa la visualización de errores en pantalla para control y depuración
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Inicia o reanuda la sesión actual del sistema
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Validación unificada de sesión: toma el ID desde `$_SESSION['usuario']['id_usuario']` o `$_SESSION['id_usuario']`
$id_usuario = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['id_usuario'] ?? 0;
if (empty($id_usuario)) {
    header("Location: login.php");
    exit();
}

// Incluye el archivo de conexión a la base de datos utilizando PDO
require_once '../config/conexion.php';

// Inicializa la variable de conexión a null de forma segura
$db = null;
try {
    $db = Conexion::obtenerConexion();
} catch (Exception $e) {
    $db = null;
}

// Recupera y normaliza el rol (minúsculas sin tildes) para decidir qué vista renderizar
$rol_raw = $_SESSION['usuario']['rol'] ?? $_SESSION['rol_usuario'] ?? $_SESSION['rol'] ?? '';
$rol_usuario = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], mb_strtolower(trim($rol_raw), 'UTF-8'));

// Determina si el usuario actual tiene rol de anfitrión (listado) o cuidador (formulario de hoja de vida)
$es_anfitrion = ($rol_usuario === 'anfitrion');

// Inicializa las variables para mensajes de error y éxito
$error = '';
$exito = '';

// Verifica o crea el registro del cuidador asociado al usuario actual en la base de datos
$id_cuidador = null;
if ($db && !$es_anfitrion) {
    // --- CAMBIO 2 ---
    // Se agrega "&& !$es_anfitrion": antes esto se ejecutaba SIEMPRE, incluso para
    // un usuario Anfitrión, creando registros vacíos e innecesarios en la tabla
    // cuidador cada vez que un anfitrión visitaba esta página. Ahora solo se crea
    // o busca el registro de cuidador cuando quien visita es realmente un cuidador.
    $stmt_c = $db->prepare("SELECT id_cuidador FROM cuidador WHERE id_usuario = ?");
    $stmt_c->execute([$id_usuario]);
    $row_c = $stmt_c->fetch(PDO::FETCH_ASSOC);

    if ($row_c) {
        // Si ya existe el registro, toma su ID
        $id_cuidador = $row_c['id_cuidador'];
    } else {
        // Si no existe, crea un registro inicial en la tabla cuidador
        $stmt_ins = $db->prepare("INSERT INTO cuidador (id_usuario) VALUES (?)");
        $stmt_ins->execute([$id_usuario]);
        $id_cuidador = $db->lastInsertId();
    }
}

// Procesa el envío del formulario mediante el método POST (exclusivo para no anfitriones)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$es_anfitrion) {
    $titulo_servicio = trim($_POST['experiencia'] ?? ''); // Almacena la experiencia seleccionada
    $tarifa          = $_POST['tarifa_diaria'] ?? 0;        // Almacena la tarifa diaria esperada
    $descripcion     = trim($_POST['descripcion_perfil'] ?? ''); // Almacena la descripción del perfil

    $documento_nombre = null;

    // Procesa la carga de archivos si se adjuntó una hoja de vida
    if (isset($_FILES['documento']) && $_FILES['documento']['error'] === UPLOAD_ERR_OK) {
        $directorio = '../uploads/hojas_de_vida/';
        // Crea el directorio de almacenamiento si no existe
        if (!file_exists($directorio)) {
            mkdir($directorio, 0777, true);
        }
        $ext = strtolower(pathinfo($_FILES['documento']['name'], PATHINFO_EXTENSION));

        // Valida que el archivo subido sea estrictamente un PDF
        if ($ext === 'pdf') {
            $documento_nombre = 'HV_' . $id_usuario . '_' . time() . '.' . $ext;
            move_uploaded_file($_FILES['documento']['tmp_name'], $directorio . $documento_nombre);
        } else {
            $error = 'Por favor adjunta únicamente archivos en formato PDF.';
        }
    }

    // Si no hay errores previos y se indicó la experiencia, guarda o actualiza en la base de datos
    if (empty($error) && !empty($titulo_servicio)) {
        if ($db) {
            // Revisa si ya existe una postulación previa para este cuidador
            $stmt_chk = $db->prepare("SELECT id_postulacion, hoja_vida FROM cuidadores_postulados WHERE id_cuidador = ?");
            $stmt_chk->execute([$id_cuidador]);
            $postulacion_existente = $stmt_chk->fetch(PDO::FETCH_ASSOC);

            // Si no se subió un nuevo documento pero ya existía uno, conserva el archivo anterior
            if (!$documento_nombre && $postulacion_existente) {
                $documento_nombre = $postulacion_existente['hoja_vida'];
            }

            if ($postulacion_existente) {
                // Actualiza la postulación existente
                $sql_post = "UPDATE cuidadores_postulados
                             SET titulo_servicio = ?, tarifa_diaria = ?, descripcion = ?, hoja_vida = ?, estado = 'Activo'
                             WHERE id_cuidador = ?";
                $stmt_pst = $db->prepare($sql_post);
                $resultado = $stmt_pst->execute([$titulo_servicio, $tarifa, $descripcion, $documento_nombre, $id_cuidador]);
            } else {
                // Inserta una nueva postulación
                $sql_post = "INSERT INTO cuidadores_postulados (id_cuidador, titulo_servicio, tarifa_diaria, descripcion, hoja_vida, estado)
                             VALUES (?, ?, ?, ?, ?, 'Activo')";
                $stmt_pst = $db->prepare($sql_post);
                $resultado = $stmt_pst->execute([$id_cuidador, $titulo_servicio, $tarifa, $descripcion, $documento_nombre]);
            }

            if ($resultado) {
                $exito = '¡Tu postulación ha sido enviada/actualizada con éxito!';
            } else {
                $error = 'Error al registrar la postulación en la base de datos.';
            }
        } else {
            $error = 'Error de conexión a la base de datos.';
        }
    }
}

// Si el usuario es anfitrión, consulta todos los cuidadores postulados con sus datos de usuario
$cuidadores_postulados = [];
if ($es_anfitrion && $db) {
    $sql_cuidadores = "SELECT cp.*, u.nombre, u.apellido, u.correo, u.telefono, u.id_usuario
                       FROM cuidadores_postulados cp
                       INNER JOIN cuidador cu ON cp.id_cuidador = cu.id_cuidador
                       INNER JOIN usuario u ON cu.id_usuario = u.id_usuario
                       ORDER BY cp.id_postulacion DESC";

    $stmt = $db->query($sql_cuidadores);
    if ($stmt) {
        $cuidadores_postulados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Recupera el nombre del usuario de la sesión para la barra de navegación
$nombre_usuario_sesion = $_SESSION['usuario']['nombre'] ?? 'Usuario';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cuidadores - Guardian Go 24/7</title>
    <!-- Carga de tipografía institucional Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/estilos.css?v=10.0">
    <style>
        /* --- CAMBIO 3 --- */
        /* header.php usa position: fixed, así que compensamos con margen superior */
        main.contenido-panel { margin-top: 120px; }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #FAF8F5; font-family: 'Plus Jakarta Sans', sans-serif; display: flex; flex-direction: column; min-height: 100vh;">

    <!-- --- CAMBIO 4 (el más importante) --- -->
    <!-- Se reemplaza el <header> escrito a mano por el header.php centralizado.
         Antes este archivo NO tenía "Solicitar Cuidado" ni "Mis Solicitudes" en
         su menú para anfitrión, y "Cuidadores" tampoco aparecía en el menú de
         panel_anfitrion.php — cada archivo tenía su propio subconjunto de enlaces
         escrito a mano. Con header.php centralizado, el menú es idéntico y
         completo sin importar desde qué página se navegue. -->
    <?php if (file_exists('header.php')) { include 'header.php'; } ?>

    <!-- Contenido Principal Dinámico -->
    <main class="contenido-panel" style="flex: 1; max-width: 1100px; margin-left: auto; margin-right: auto; margin-bottom: 40px; padding: 0 20px; width: 100%; box-sizing: border-box;">

        <?php if ($es_anfitrion): ?>
            <!-- Vista para Anfitriones: Listado de Cuidadores Disponibles -->
            <div style="text-align: center; margin-bottom: 30px;">
                <h1 style="color: #1B3A2B; font-size: 2.1rem; font-weight: 700; margin-bottom: 5px;">
                    Cuidadores Disponibles & Postulados
                </h1>
                <p style="color: #666; font-size: 0.95rem; margin: 0;">
                    Revisa las hojas de vida y perfiles de los cuidadores verificados postulados en la plataforma.
                </p>
            </div>

            <?php if (empty($cuidadores_postulados)): ?>
                <div style="background: #FFF; padding: 40px; text-align: center; border-radius: 12px; border: 1px solid #EAEAEA; box-shadow: 0 4px 10px rgba(0,0,0,0.03);">
                    <p style="color: #666; font-size: 1.05rem; margin: 0;">
                        🍃 Aún no hay candidaturas registradas en el sistema. Vuelve a consultar más tarde.
                    </p>
                </div>
            <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 25px;">
                    <?php foreach ($cuidadores_postulados as $cuidador): ?>
                        <div style="background: #FFFFFF; border-radius: 12px; padding: 25px; border: 1px solid #EAEAEA; box-shadow: 0 4px 10px rgba(0,0,0,0.03); display: flex; flex-direction: column; justify-content: space-between;">
                            <div>
                                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 15px;">
                                    <h3 style="margin: 0; color: #1B3A2B; font-size: 1.15rem; font-weight: 700;">
                                        <?= htmlspecialchars(($cuidador['nombre'] ?? 'Cuidador') . ' ' . ($cuidador['apellido'] ?? '')) ?>
                                    </h3>
                                    <span style="background: #E2ECE9; color: #2D6A4F; font-size: 0.75rem; padding: 4px 10px; border-radius: 12px; font-weight: 700;">
                                        Verificado
                                    </span>
                                </div>

                                <p style="font-size: 0.9rem; color: #444; margin: 8px 0;">
                                    <strong>Experiencia:</strong> <?= htmlspecialchars($cuidador['titulo_servicio'] ?? 'Sin especificar') ?>
                                </p>

                                <p style="font-size: 0.9rem; color: #444; margin: 8px 0;">
                                    <strong>Tarifa diaria:</strong>
                                    <span style="color: #D4A373; font-weight: 700;">
                                        $<?= number_format($cuidador['tarifa_diaria'] ?? 0, 0, ',', '.') ?>
                                    </span>
                                </p>

                                <p style="font-size: 0.88rem; color: #666; line-height: 1.4; margin: 12px 0 20px 0; background: #FAF8F5; padding: 12px; border-radius: 8px;">
                                    "<?= htmlspecialchars($cuidador['descripcion'] ?? 'Sin descripción de perfil disponible.') ?>"
                                </p>
                            </div>

                            <div style="display: flex; flex-direction: column; gap: 10px; border-top: 1px solid #EAEAEA; padding-top: 15px;">
                                <?php if (!empty($cuidador['hoja_vida'])): ?>
                                    <a href="../uploads/hojas_de_vida/<?= htmlspecialchars($cuidador['hoja_vida']) ?>" target="_blank" style="text-align: center; background: #1B3A2B; color: #FFF; padding: 10px; border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 0.85rem;">
                                        📄 Ver Hoja de Vida / Certificados (PDF)
                                    </a>
                                <?php else: ?>
                                    <span style="text-align: center; color: #999; font-size: 0.82rem; font-style: italic;">
                                        Sin documento PDF adjunto
                                    </span>
                                <?php endif; ?>

                                <!-- Parámetro GET unificado `destinatario` para abrir el chat directamente con el cuidador -->
                                <a href="mensajeria.php?destinatario=<?= (int)$cuidador['id_usuario'] ?>" style="text-align: center; background: #D4A373; color: #FFF; padding: 10px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 0.85rem;">
                                    💬 Contactar por Mensajería
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <!-- Vista para Cuidadores: Formulario de Postulación y Actualización -->
            <div style="text-align: center; margin-bottom: 30px;">
                <h1 style="color: #1B3A2B; font-size: 2.1rem; font-weight: 700; margin-bottom: 5px;">
                    Postulación para Cuidadores
                </h1>
                <p style="color: #666; font-size: 0.95rem; margin: 0;">
                    Completa tu perfil y adjunta tu hoja de vida para prestar tus servicios en Guardian Go 24/7.
                </p>
            </div>

            <div style="background: #FFFFFF; max-width: 650px; margin: 0 auto; padding: 35px 30px; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.03); border: 1px solid #EAEAEA;">

                <!-- Alerta de éxito -->
                <?php if ($exito !== ''): ?>
                    <div style="background: #D4EDDA; color: #155724; padding: 12px 16px; border-radius: 8px; font-size: 0.9rem; margin-bottom: 20px; border: 1px solid #C3E6CB;">
                        <?= htmlspecialchars($exito) ?>
                    </div>
                <?php endif; ?>

                <!-- Alerta de error -->
                <?php if ($error !== ''): ?>
                    <div style="background: #F8D7DA; color: #721C24; padding: 12px 16px; border-radius: 8px; font-size: 0.9rem; margin-bottom: 20px; border: 1px solid #F5C6CB;">
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form action="cuidadores.php" method="POST" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 20px;">

                    <div>
                        <label style="display: block; font-size: 0.88rem; font-weight: 600; color: #1B3A2B; margin-bottom: 8px;">
                            Experiencia Previa *
                        </label>
                        <select name="experiencia" style="width: 100%; padding: 12px 14px; border-radius: 8px; border: 1px solid #CCC; outline: none; font-size: 0.9rem; background: #FFF; box-sizing: border-box;" required>
                            <option value="" disabled selected>Selecciona un rango...</option>
                            <option value="Sin experiencia previa">Menos de 1 año (Iniciando)</option>
                            <option value="1 a 3 años de experiencia">1 a 3 años de experiencia</option>
                            <option value="3 a 5 años de experiencia">3 a 5 años de experiencia</option>
                            <option value="Más de 5 años de experiencia">Más de 5 años (Profesional / Veterinario)</option>
                        </select>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.88rem; font-weight: 600; color: #1B3A2B; margin-bottom: 8px;">
                            Tarifa Diaria Esperada ($) *
                        </label>
                        <input type="number" name="tarifa_diaria" placeholder="Ej. 50000" style="width: 100%; padding: 12px 14px; border-radius: 8px; border: 1px solid #CCC; outline: none; font-size: 0.9rem; box-sizing: border-box;" required>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.88rem; font-weight: 600; color: #1B3A2B; margin-bottom: 8px;">
                            Presentación / Breve Descripción *
                        </label>
                        <textarea name="descripcion_perfil" rows="3" placeholder="Describe tus conocimientos, amor por las mascotas o plantas..." style="width: 100%; padding: 12px 14px; border-radius: 8px; border: 1px solid #CCC; outline: none; font-size: 0.9rem; font-family: inherit; box-sizing: border-box;" required></textarea>
                    </div>

                    <div>
                        <label style="display: block; font-size: 0.88rem; font-weight: 600; color: #1B3A2B; margin-bottom: 8px;">
                            Adjuntar Hoja de Vida / Certificados (PDF)
                        </label>
                        <input type="file" name="documento" accept=".pdf" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #CCC; font-size: 0.85rem; box-sizing: border-box; background: #FFF;">
                    </div>

                    <button type="submit" style="width: 100%; padding: 12px; border-radius: 8px; border: none; background: #2D6A4F; color: #FFF; font-weight: 700; font-size: 1rem; cursor: pointer; margin-top: 10px;">
                        Enviar Postulación
                    </button>
                </form>
            </div>
        <?php endif; ?>

    </main>

    <!-- Pie de página institucional -->
    <footer style="background: #1B3A2B; color: #FFF; text-align: center; padding: 18px; width: 100%; box-sizing: border-box; margin-top: auto;">
        <p style="margin: 0; font-size: 0.85rem; color: #D8F3DC;">
            © 2026 Guardian Go 24/7. Thomas Cortes y Tatiana Herrera Ficha 3186631
        </p>
    </footer>

</body>
</html>