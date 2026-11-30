<?php
/**
 * ==============================================================================
 * Archivo: ofertas.php
 * Descripción: Muro donde los cuidadores visualizan las solicitudes de los
 * anfitriones y pueden dar clic para postularse directamente.
 * Proyecto: Guardian Go 24/7
 * Autores: Leydi Tatiana Herrera y Thomas Cortés (Ficha 3186631)
 * ==============================================================================
 */

// 1. Forzar el reporte de errores para depuración en pantalla
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. Iniciar sesión de forma segura si no está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 3. Validación unificada de sesión y restricción por rol: esta cartelera de ofertas es exclusiva para cuidadores
$id_usuario_sesion = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['id_usuario'] ?? null;
$rol_raw = $_SESSION['usuario']['rol'] ?? $_SESSION['rol_usuario'] ?? $_SESSION['rol'] ?? '';
$rol_normalizado = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], mb_strtolower(trim($rol_raw), 'UTF-8'));

if (empty($id_usuario_sesion)) {
    header("Location: login.php");
    exit();
}
if ($rol_normalizado !== 'cuidador') {
    header("Location: panel_anfitrion.php");
    exit();
}

// 4. Importar la conexión a la base de datos con PDO mediante una ruta relativa
require_once __DIR__ . '/../config/conexion.php'; 

$ofertas = [];
$error_db = "";

try {
    // 5. Instanciar la conexión a la base de datos
    $db = Conexion::obtenerConexion();

    // 6. Consultar todas las solicitudes de cuidado junto con el nombre y apellido del anfitrión
    $sql = "SELECT s.*, CONCAT(u.nombre, ' ', u.apellido) AS nombre_anfitrion 
            FROM solicitud_cuidado s 
            LEFT JOIN usuario u ON s.id_usuario = u.id_usuario 
            ORDER BY s.id_solicitud DESC";
            
    $stmt = $db->query($sql);
    $ofertas = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    // 7. Capturar cualquier error imprevisto de base de datos
    $error_db = "Error técnico: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ofertas Disponibles - Guardian Go 24/7</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/estilos.css?v=55.0">
    <style>
        main.contenido-panel { margin-top: 120px; }
    </style>
</head>
<body style="background-color: #FAF8F5; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; display: flex; flex-direction: column; min-height: 100vh;">

    <!-- 8. Incluir el menú de navegación superior unificado si existe -->
    <?php if (file_exists('header.php')) { include 'header.php'; } ?>

    <!-- 9. Contenedor principal de la vista de ofertas -->
    <main class="contenido-panel" style="flex: 1; max-width: 1100px; margin-left: auto; margin-right: auto; margin-bottom: 40px; padding: 0 20px; width: 100%; box-sizing: border-box;">
        
        <div style="text-align: center; margin-bottom: 30px;">
            <h2 style="color: #1B3A2B; margin: 0 0 10px 0; font-size: 2rem; font-weight: 700;">
                Ofertas de Cuidado Disponibles
            </h2>
            <p style="color: #666; font-size: 0.95rem; margin: 0;">
                Revisa las solicitudes publicadas por los anfitriones y postúlate con tu experiencia y hoja de vida.
            </p>
        </div>

        <!-- 10. Desplegar alerta visual si ocurre un error en la base de datos -->
        <?php if (!empty($error_db)): ?>
            <div style="background: #F8D7DA; color: #721C24; padding: 15px; border-radius: 8px; text-align: center; margin-bottom: 20px;">
                <?= htmlspecialchars($error_db) ?>
            </div>
        <?php endif; ?>

        <!-- 11. Cuadrícula responsiva que organiza dinámicamente cada oferta disponible -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 25px; margin-bottom: 40px;">

            <?php if (!empty($ofertas)): ?>
                <?php foreach ($ofertas as $oferta): ?>
                    <div style="background: #FFFFFF; padding: 22px; border-radius: 12px; border: 1px solid #EAEAEA; box-shadow: 0 4px 10px rgba(0,0,0,0.03); display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                <!-- Columna real `tipo` de la tabla `solicitud_cuidado` -->
                                <span style="background: #D8F3DC; color: #1B3A2B; font-size: 0.75rem; font-weight: 700; padding: 5px 12px; border-radius: 15px;">
                                    <?= htmlspecialchars($oferta['tipo'] ?? 'Servicio General') ?>
                                </span>
                                <span style="font-size: 0.8rem; color: #D4A373; font-weight: 700;">
                                    Estado: <?= htmlspecialchars($oferta['estado'] ?? 'Activa') ?>
                                </span>
                            </div>

                            <h3 style="color: #1B3A2B; margin: 0 0 10px 0; font-size: 1.15rem; font-weight: 700;">
                                <?= htmlspecialchars($oferta['titulo'] ?? 'Solicitud #' . $oferta['id_solicitud']) ?>
                            </h3>

                            <p style="color: #555; font-size: 0.88rem; line-height: 1.6; margin-bottom: 15px;">
                                <strong>Anfitrión:</strong> <?= htmlspecialchars($oferta['nombre_anfitrion'] ?? 'Anfitrión') ?><br>
                                <strong>Ubicación:</strong> <?= htmlspecialchars($oferta['ubicacion'] ?? 'No especificada') ?><br>
                                <strong>Fechas:</strong> <?= htmlspecialchars($oferta['fecha_inicio'] ?? '') ?> al <?= htmlspecialchars($oferta['fecha_fin'] ?? '') ?><br>
                                <!-- Columna real `tarifa` de la tabla `solicitud_cuidado` -->
                                <strong>Tarifa ofrecida:</strong> $<?= number_format((float)($oferta['tarifa'] ?? 0), 0) ?><br>
                                <hr style="border: 0; border-top: 1px solid #EAEAEA; margin: 10px 0;">
                                <em style="color: #666;"><?= nl2br(htmlspecialchars($oferta['descripcion'] ?? '')) ?></em>
                            </p>
                        </div>

                        <!-- 12. Enlace corregido que apunta exactamente a registrar_postulacion.php -->
                        <div>
                            <a href="registrar_postulacion.php?id_solicitud=<?= $oferta['id_solicitud'] ?>" style="display: block; text-align: center; border: none; padding: 12px; border-radius: 8px; font-weight: 700; text-decoration: none; background: #D4A373; color: #FFF; font-size: 0.9rem; transition: background 0.3s ease;">
                                Postularme al Trabajo
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 50px; background: #FFFFFF; border-radius: 12px; border: 1px solid #EAEAEA;">
                    <p style="color: #666; font-size: 1rem; margin: 0;">
                        🍃 No hay ofertas o solicitudes de cuidado publicadas en este momento por los anfitriones.
                    </p>
                </div>
            <?php endif; ?>

        </div>
    </main>

    <footer style="background: #1B3A2B; color: #FFF; text-align: center; padding: 18px; width: 100%; box-sizing: border-box; margin-top: auto;">
        <p style="margin: 0; font-size: 0.85rem; color: #D8F3DC;">
            © 2026 Guardian Go 24/7. Thomas Cortes y Tatiana Herrera Ficha 3186631
        </p>
    </footer>

</body>
</html>