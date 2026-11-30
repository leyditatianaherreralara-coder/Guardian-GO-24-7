<?php
/**
 * ==============================================================================
 * Archivo: mis_postulaciones.php
 * Descripción: Panel donde el cuidador visualiza las ofertas a las que se ha 
 * postulado, mostrando los detalles de la solicitud y un cuadro destacado con 
 * el estado actual de la postulación (pendiente, aceptada, rechazada).
 * Proyecto: Guardian Go 24/7
 * Autores: Leydi Tatiana Herrera y Thomas Cortés (Ficha 3186631)
 * ==============================================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Lectura unificada de sesión y validación estricta de rol: esta vista pertenece al cuidador
$id_usuario = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['id_usuario'] ?? $_SESSION['id'] ?? null;
$rol_raw    = $_SESSION['usuario']['rol'] ?? $_SESSION['rol_usuario'] ?? $_SESSION['rol'] ?? '';
$rol_norm   = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], mb_strtolower(trim($rol_raw), 'UTF-8'));

if (empty($id_usuario)) {
    header("Location: login.php");
    exit();
}
if ($rol_norm !== 'cuidador') {
    header("Location: panel_anfitrion.php");
    exit();
}

require_once __DIR__ . '/../config/conexion.php';

$postulaciones = [];
$error_db = "";

try {
    $db = Conexion::obtenerConexion();

    // Se seleccionan columnas con alias explícitos (`tarifa_ofrecida`, `estado_solicitud`, `tarifa_postulacion`)
    // para evitar que `s.estado` o `s.tarifa` de `solicitud_cuidado` sobrescriban `p.estado` y `p.tarifa` de `postulacion`.
    $sql = "SELECT s.id_solicitud, s.id_usuario, s.titulo, s.fecha_inicio, s.fecha_fin, s.ubicacion,
                   s.tarifa AS tarifa_ofrecida, s.tipo, s.estado AS estado_solicitud,
                   p.id_postulacion, p.id_cuidador, p.tarifa AS tarifa_postulacion, p.mensaje, p.estado,
                   CONCAT(u.nombre, ' ', u.apellido) AS nombre_anfitrion
            FROM postulacion p
            INNER JOIN solicitud_cuidado s ON p.id_solicitud = s.id_solicitud
            LEFT JOIN usuario u ON s.id_usuario = u.id_usuario
            WHERE p.id_cuidador = ?
            ORDER BY p.id_postulacion DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute([$id_usuario]);
    $postulaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_db = "Error al cargar las postulaciones: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Postulaciones - Guardian Go 24/7</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/estilos.css?v=58.0">
    <style>
        main.contenido-panel { margin-top: 120px; }
    </style>
</head>
<body style="background-color: #FAF8F5; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; display: flex; flex-direction: column; min-height: 100vh;">

    <?php if (file_exists('header.php')) { include 'header.php'; } ?>

    <main class="contenido-panel" style="flex: 1; max-width: 1100px; margin-left: auto; margin-right: auto; margin-bottom: 40px; padding: 0 20px; width: 100%; box-sizing: border-box;">

        <div style="text-align: center; margin-bottom: 30px;">
            <h2 style="color: #1B3A2B; margin: 0 0 10px 0; font-size: 2rem; font-weight: 700;">
                Mis Postulaciones de Trabajo
            </h2>
            <p style="color: #666; font-size: 0.95rem; margin: 0;">
                Aquí puedes verificar el estado de tus postulaciones a las solicitudes de los anfitriones.
            </p>
        </div>

        <?php if (isset($_GET['exito']) || isset($_GET['mensaje'])): ?>
            <div style="background: #D8F3DC; color: #1B3A2B; padding: 15px; border-radius: 8px; text-align: center; margin-bottom: 20px; font-weight: 600;">
                <?= htmlspecialchars($_GET['exito'] ?? $_GET['mensaje']) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_db)): ?>
            <div style="background: #F8D7DA; color: #721C24; padding: 15px; border-radius: 8px; text-align: center; margin-bottom: 20px;">
                <?= htmlspecialchars($error_db) ?>
            </div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 25px; margin-bottom: 40px;">
            <?php if (!empty($postulaciones)): ?>
                <?php foreach ($postulaciones as $post): ?>
                    <?php
                        // --- CAMBIO: normalizamos el estado porque distintos módulos lo guardan
                        // con mayúsculas distintas ('aceptado' vs 'Aceptada'), así no se nos escapa ningún caso.
                        $estado_norm  = strtolower(trim($post['estado'] ?? 'pendiente'));
                        $es_aceptada  = in_array($estado_norm, ['aceptado', 'aceptada']);
                        $es_rechazada = in_array($estado_norm, ['rechazado', 'rechazada']);
                        $id_anfitrion_post = $post['id_usuario'] ?? null;
                    ?>
                    <div style="background: #FFFFFF; padding: 22px; border-radius: 12px; border: 1px solid #EAEAEA; box-shadow: 0 4px 10px rgba(0,0,0,0.03); display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                <span style="background: #D8F3DC; color: #1B3A2B; font-size: 0.75rem; font-weight: 700; padding: 5px 12px; border-radius: 15px;">
                                    Solicitud #<?= htmlspecialchars($post['id_solicitud']) ?>
                                </span>
                                <span style="font-size: 0.8rem; font-weight: 700; text-transform: uppercase; color: <?= $es_aceptada ? '#2D6A4F' : ($es_rechazada ? '#D90429' : '#D4A373') ?>;">
                                    Estado: <?= htmlspecialchars($post['estado'] ?? 'Pendiente') ?>
                                </span>
                            </div>

                            <h3 style="color: #1B3A2B; margin: 0 0 10px 0; font-size: 1.15rem; font-weight: 700;">
                                <?= htmlspecialchars($post['titulo'] ?? 'Trabajo de Cuidado') ?>
                            </h3>

                            <p style="color: #555; font-size: 0.88rem; line-height: 1.6; margin-bottom: 15px;">
                                <strong>Anfitrión:</strong> <?= htmlspecialchars($post['nombre_anfitrion'] ?? 'Anfitrión') ?><br>
                                <strong>Ubicación:</strong> <?= htmlspecialchars($post['ubicacion'] ?? 'No especificada') ?><br>
                                <strong>Fechas:</strong> <?= htmlspecialchars($post['fecha_inicio'] ?? '') ?> al <?= htmlspecialchars($post['fecha_fin'] ?? '') ?><br>
                                <strong>Tarifa ofrecida:</strong> $<?= number_format((float)($post['tarifa_ofrecida'] ?? 0), 0) ?><br>
                            </p>
                        </div>

                        <!-- --- CAMBIO: el cuadro destacado ahora cambia según el estado real, con CTA a mensajería si fue aceptada --- -->
                        <?php if ($es_aceptada): ?>
                            <div style="background: #D8F3DC; border-left: 4px solid #2D6A4F; padding: 12px; border-radius: 0 8px 8px 0; font-size: 0.85rem; color: #1B4332; font-weight: 600; margin-bottom: 10px;">
                                🎉 ¡Fuiste aceptado para esta oferta! Coordina los detalles con el anfitrión.
                            </div>
                            <?php if ($id_anfitrion_post): ?>
                                <a href="mensajeria.php?destinatario=<?= (int)$id_anfitrion_post ?>&asunto=<?= urlencode('Sobre la oferta: ' . ($post['titulo'] ?? '')) ?>" style="text-align: center; background: #2D6A4F; color: #FFF; padding: 10px; border-radius: 8px; font-weight: 700; text-decoration: none; font-size: 0.85rem; display: block;">
                                    💬 Revisar Mensajes
                                </a>
                            <?php endif; ?>
                        <?php elseif ($es_rechazada): ?>
                            <div style="background: #F8D7DA; border-left: 4px solid #D90429; padding: 12px; border-radius: 0 8px 8px 0; font-size: 0.85rem; color: #721C24; font-weight: 600;">
                                No fuiste seleccionado para esta oferta en esta ocasión.
                            </div>
                        <?php else: ?>
                            <div style="background: #F4F1EA; border-left: 4px solid #D4A373; padding: 12px; border-radius: 0 8px 8px 0; font-size: 0.85rem; color: #1B4332; font-weight: 600;">
                                ✨ ¡Te postulaste a esta oferta! Esperando respuesta del anfitrión.
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 50px; background: #FFFFFF; border-radius: 12px; border: 1px solid #EAEAEA;">
                    <p style="color: #666; font-size: 1rem; margin: 0;">
                        📋 Aún no te has postulado a ninguna oferta de trabajo. Dirígete a "Ofertas Disponibles" para postularte.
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