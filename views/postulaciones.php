<?php
/**
 * 1. Módulo de Gestión de Ofertas, Solicitudes y Postulaciones - Guardian Go 24/7.
 * 2. Ubicación: view/postulaciones.php.
 * 3. Autores: Leydi Tatiana Herrera y Thomas Cortés (Ficha 3186631).
 *
 * NOTA: Este archivo es el panel unificado de solicitudes y ofertas para ambos
 * roles dentro de la plataforma.
 */

// 4. Configuración inicial para forzar el reporte detallado de errores en pantalla
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 5. Inicialización segura de la sesión PHP si no se encuentra activa previamente
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 6. Validación unificada de sesión: verifica el ID de usuario antes de consultar solicitudes
$id_usuario = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['id_usuario'] ?? 0;
if (empty($id_usuario)) {
    header("Location: login.php");
    exit();
}

// 7. Lectura y normalización del rol (minúsculas sin tildes) desde la sesión
$rolActual  = $_SESSION['usuario']['rol'] ?? $_SESSION['rol_usuario'] ?? $_SESSION['rol'] ?? '';
$rolNorm    = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], mb_strtolower(trim($rolActual), 'UTF-8'));

// 8. Determina si la vista se muestra en modo anfitrión (sus solicitudes) o cuidador (todas las ofertas)
$es_anfitrion = ($rolNorm === 'anfitrion');

// 9. Importación del archivo centralizado de conexión a la base de datos mediante PDO
require_once __DIR__ . '/../config/conexion.php';

$solicitudes = [];
$errorDb = "";

try {
    // 10. Obtención de la instancia activa de la conexión a la base de datos
    $db = Conexion::obtenerConexion();

    if ($es_anfitrion) {
        // 11. Consulta SQL específica para que el anfitrión visualice únicamente las solicitudes que él mismo publicó
        $sql = "SELECT s.* FROM solicitud_cuidado s WHERE s.id_usuario = ? ORDER BY s.id_solicitud DESC";
        $stmt = $db->prepare($sql);
        $stmt->execute([$id_usuario]);
        $solicitudes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // 12. Consulta SQL general para que el cuidador consulte el muro completo de ofertas incluyendo datos del anfitrión
        $sql = "SELECT s.*, CONCAT(u.nombre, ' ', u.apellido) AS nombre_anfitrion
                FROM solicitud_cuidado s
                LEFT JOIN usuario u ON s.id_usuario = u.id_usuario
                ORDER BY s.id_solicitud DESC";
        $stmt = $db->query($sql);
        $solicitudes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    // 13. Captura de excepciones PDO para almacenar el mensaje técnico en caso de fallo en la consulta
    $errorDb = "Error técnico en la base de datos: " . $e->getMessage();
}

// 14. Recuperación del nombre del usuario activo en la sesión para mostrarlo si es requerido
$nombre_usuario_sesion = $_SESSION['usuario']['nombre'] ?? 'Usuario';
?>
<!DOCTYPE html>
<!-- 15. Define el tipo de documento como HTML5 y establece el idioma principal en español -->
<html lang="es">
<head>
    <!-- 16. Establece la codificación de caracteres estándar a UTF-8 -->
    <meta charset="UTF-8">
    <!-- 17. Configura la escala y adaptabilidad para dispositivos móviles -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- 18. Título dinámico de la pestaña según el rol del usuario autenticado -->
    <title><?= $es_anfitrion ? 'Mis Solicitudes - Guardian Go 24/7' : 'Muro de Postulaciones y Ofertas - Guardian Go 24/7' ?></title>
    <!-- 19. Importación de tipografía corporativa Plus Jakarta Sans desde Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- 20. Enlace a la hoja de estilos general con control de versiones para evitar caché -->
    <link rel="stylesheet" href="../css/estilos.css?v=44.0">
    <style>
        /* 21. Compensación de margen superior para evitar que la barra de navegación fija cubra el contenido */
        main.contenido-panel { margin-top: 120px; }
    </style>
</head>
<!-- 22. Cuerpo de la página con diseño flexible y color de fondo institucional -->
<body style="background-color: #FAF8F5; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; display: flex; flex-direction: column; min-height: 100vh;">

    <!-- 23. Inclusión de la cabecera unificada y dinámica según el rol del usuario -->
    <?php if (file_exists('header.php')) { include 'header.php'; } ?>

    <!-- 24. Contenedor principal de la sección de ofertas y postulaciones -->
    <main class="contenido-panel" style="flex: 1; max-width: 1100px; margin-left: auto; margin-right: auto; margin-bottom: 40px; padding: 0 20px; width: 100%; box-sizing: border-box;">
        
        <!-- 25. Encabezado descriptivo centralizado -->
        <div style="text-align: center; margin-bottom: 30px;">
            <h2 style="color: #1B3A2B; margin-bottom: 10px; font-size: 2rem; font-weight: 700;">
                <?= $es_anfitrion ? 'Panel de Mis Solicitudes Publicadas' : 'Muro de Solicitudes y Postulaciones' ?>
            </h2>
            <p style="color: #666; font-size: 0.95rem; margin: 0;">
                <?= $es_anfitrion ? 'Administra los servicios que has publicado para el cuidado de tus mascotas u hogar.' : 'Consulta las ofertas disponibles y postúlate para brindar tus servicios.' ?>
            </p>
        </div>

        <!-- 26. Bloque condicional para la notificación de errores técnicos en base de datos -->
        <?php if (!empty($errorDb)): ?>
            <div style="background: #F8D7DA; color: #721C24; padding: 15px; border-radius: 8px; text-align: center; margin-bottom: 20px; border: 1px solid #F5C6CB;">
                <?= htmlspecialchars($errorDb) ?>
            </div>
        <?php endif; ?>

        <!-- 27. Contenedor en cuadrícula (Grid) adaptativo para las tarjetas de servicios -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 25px; margin-bottom: 40px;">

            <?php if (!empty($solicitudes)): ?>
                <?php foreach ($solicitudes as $solicitud): ?>
                    <!-- 28. Tarjeta individual para cada solicitud u oferta de trabajo -->
                    <div style="background: #FFFFFF; padding: 22px; border-radius: 12px; border: 1px solid #EAEAEA; box-shadow: 0 4px 10px rgba(0,0,0,0.03); display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <!-- 29. Encabezado interno de la tarjeta con la columna real `tipo` y `estado` de `solicitud_cuidado` -->
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                <span style="background: #D8F3DC; color: #1B3A2B; font-size: 0.75rem; font-weight: 700; padding: 5px 12px; border-radius: 15px;">
                                    <?= htmlspecialchars($solicitud['tipo'] ?? 'Servicio General') ?>
                                </span>
                                <span style="font-size: 0.8rem; color: #D4A373; font-weight: 700;">
                                    Estado: <?= htmlspecialchars($solicitud['estado'] ?? 'Activa') ?>
                                </span>
                            </div>

                            <!-- 30. Título de la solicitud -->
                            <h3 style="color: #1B3A2B; margin: 0 0 10px 0; font-size: 1.15rem; font-weight: 700;">
                                <?= htmlspecialchars($solicitud['titulo'] ?? 'Solicitud #' . $solicitud['id_solicitud']) ?>
                            </h3>

                            <!-- 31. Descripción y metadatos de ubicación, fechas y tarifas -->
                            <p style="color: #555; font-size: 0.88rem; line-height: 1.6; margin-bottom: 15px;">
                                <?php if (!$es_anfitrion): ?>
                                    <strong>Anfitrión:</strong> <?= htmlspecialchars($solicitud['nombre_anfitrion'] ?? 'Anfitrión') ?><br>
                                <?php endif; ?>
                                <strong>Ubicación:</strong> <?= htmlspecialchars($solicitud['ubicacion'] ?? 'No especificada') ?><br>
                                <strong>Fechas:</strong> <?= htmlspecialchars($solicitud['fecha_inicio']) ?> al <?= htmlspecialchars($solicitud['fecha_fin']) ?><br>
                                <strong>Tarifa ofrecida:</strong> $<?= number_format((float)($solicitud['tarifa'] ?? 0), 0) ?><br>
                                <hr style="border: 0; border-top: 1px solid #EAEAEA; margin: 10px 0;">
                                <em style="color: #666;"><?= nl2br(htmlspecialchars($solicitud['descripcion'] ?? '')) ?></em>
                            </p>
                        </div>

                        <!-- 32. Pie de la tarjeta con acciones dinámicas según el rol de sesión -->
                        <div>
                            <?php if ($es_anfitrion): ?>
                                <!-- 33. Enlace al flujo de aprobación pasando el `id_solicitud` específico -->
                                <div style="display: flex; gap: 10px;">
                                    <a href="aprobar_cuidador.php?id_solicitud=<?= (int)$solicitud['id_solicitud'] ?>" style="flex: 1; text-align: center; background: #2D6A4F; color: #FFF; padding: 10px; border-radius: 8px; font-weight: 700; text-decoration: none; font-size: 0.85rem;">
                                        Ver Postulantes
                                    </a>
                                </div>
                            <?php else: ?>
                                <!-- 34. Ruta corregida: envía el ID de la solicitud al script existente registrar_postulacion.php -->
                                <a href="registrar_postulacion.php?id_solicitud=<?= (int)$solicitud['id_solicitud'] ?>" style="display: block; text-align: center; border: none; padding: 12px; border-radius: 8px; font-weight: 700; text-decoration: none; background: #D4A373; color: #FFF; font-size: 0.9rem; transition: background 0.3s ease;">
                                    Postularme al Trabajo
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- 35. Estado vacío cuando no existen registros devueltos por la consulta -->
                <div style="grid-column: 1 / -1; text-align: center; padding: 50px; background: #FFFFFF; border-radius: 12px; border: 1px solid #EAEAEA;">
                    <p style="color: #666; font-size: 1rem; margin: 0;">
                        🍃 <?= $es_anfitrion ? 'Aún no has publicado ninguna solicitud de cuidado. Puedes crear una desde la sección de servicios.' : 'No hay solicitudes de cuidado disponibles en este momento.' ?>
                    </p>
                </div>
            <?php endif; ?>

        </div>
    </main>

    <!-- 36. Pie de página institucional del proyecto -->
    <footer style="background: #1B3A2B; color: #FFF; text-align: center; padding: 18px; width: 100%; box-sizing: border-box; margin-top: auto;">
        <p style="margin: 0; font-size: 0.85rem; color: #D8F3DC;">
            © 2026 Guardian Go 24/7. Thomas Cortes y Tatiana Herrera Ficha 3186631
        </p>
    </footer>

</body>
</html>