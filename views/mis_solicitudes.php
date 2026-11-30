<?php
/**
 * Panel de Solicitudes Publicadas por el Anfitrión
 * Ubicación: views/mis_solicitudes.php
 * Proyecto: Guardian Go 24/7
 * Autores: Leydi Tatiana Herrera y Thomas Cortés (Ficha 3186631)
 */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Lectura unificada del ID del usuario autenticado; si no existe sesión, redirige al login
$id_usuario = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['id_usuario'] ?? 0;
if (empty($id_usuario)) {
    header("Location: login.php");
    exit();
}

// Recupera y normaliza el rol (minúsculas sin tildes) para restringir esta vista solo a anfitriones
$rolActual  = $_SESSION['usuario']['rol'] ?? $_SESSION['rol_usuario'] ?? $_SESSION['rol'] ?? '';
$rolNorm    = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], mb_strtolower(trim($rolActual), 'UTF-8'));

if ($rolNorm !== 'anfitrion') {
    header('Location: panel_cuidador.php');
    exit;
}

require_once __DIR__ . '/../config/conexion.php';

$mis_solicitudes = [];
$errorDb = "";

try {
    $db = Conexion::obtenerConexion();

    // --- CAMBIO: se agrega subconsulta para contar postulantes reales por solicitud ---
    $sql = "SELECT sc.*,
                   (SELECT COUNT(*) FROM postulacion p WHERE p.id_solicitud = sc.id_solicitud AND (p.estado IS NULL OR TRIM(p.estado) = '' OR LOWER(p.estado) = 'pendiente')) AS num_postulantes
            FROM solicitud_cuidado sc
            WHERE sc.id_usuario = ?
            ORDER BY sc.id_solicitud DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute([$id_usuario]);
    $mis_solicitudes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $errorDb = "No se pudieron cargar tus solicitudes en este momento: " . $e->getMessage();
}

$nombre_usuario_sesion = $_SESSION['usuario']['nombre'] ?? 'Anfitrión';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Solicitudes - Guardian Go 24/7</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/estilos.css?v=44.0">
    <style>
        main.contenido-panel { margin-top: 120px; }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #FAF8F5; font-family: 'Plus Jakarta Sans', sans-serif; display: flex; flex-direction: column; min-height: 100vh;">

    <?php if (file_exists('header.php')) { include 'header.php'; } ?>

    <main class="contenido-panel" style="flex: 1; max-width: 1100px; margin-left: auto; margin-right: auto; margin-bottom: 40px; padding: 0 20px; width: 100%; box-sizing: border-box;">

        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 15px;">
            <div>
                <h2 style="color: #1B3A2B; margin: 0 0 5px 0; font-size: 2rem; font-weight: 700;">
                    Mis Solicitudes de Cuidado
                </h2>
                <p style="color: #666; font-size: 0.95rem; margin: 0;">
                    Gestiona los servicios que has publicado y revisa el estado de tus ofertas.
                </p>
            </div>
            <a href="servicios.php" style="background: #D4A373; color: #FFF; padding: 12px 20px; border-radius: 8px; font-weight: 700; text-decoration: none; font-size: 0.9rem; box-shadow: 0 2px 6px rgba(0,0,0,0.05);">
                + Publicar Nueva Solicitud
            </a>
        </div>

        <?php if (!empty($errorDb)): ?>
            <div style="background: #F8D7DA; color: #721C24; padding: 15px; border-radius: 8px; text-align: center; margin-bottom: 20px; border: 1px solid #F5C6CB;">
                <?= htmlspecialchars($errorDb) ?>
            </div>
        <?php endif; ?>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 25px; margin-bottom: 40px;">

            <?php if (!empty($mis_solicitudes)): ?>
                <?php foreach ($mis_solicitudes as $solicitud): ?>
                    <?php $num = (int)($solicitud['num_postulantes'] ?? 0); ?>
                    <div style="background: #FFFFFF; padding: 22px; border-radius: 12px; border: 1px solid #EAEAEA; box-shadow: 0 4px 10px rgba(0,0,0,0.03); display: flex; flex-direction: column; justify-content: space-between;">
                        <div>
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                <span style="background: #D8F3DC; color: #1B3A2B; font-size: 0.75rem; font-weight: 700; padding: 5px 12px; border-radius: 15px;">
                                    <?= htmlspecialchars($solicitud['tipo'] ?? 'Servicio General') ?>
                                </span>
                                <span style="font-size: 0.8rem; color: #D4A373; font-weight: 700;">
                                    Estado: <?= htmlspecialchars($solicitud['estado'] ?? 'Activa') ?>
                                </span>
                            </div>

                            <h3 style="color: #1B3A2B; margin: 0 0 10px 0; font-size: 1.15rem; font-weight: 700;">
                                <?= htmlspecialchars($solicitud['titulo'] ?? 'Solicitud #' . $solicitud['id_solicitud']) ?>
                            </h3>

                            <p style="color: #555; font-size: 0.88rem; line-height: 1.6; margin-bottom: 15px;">
                                <strong>Ubicación:</strong> <?= htmlspecialchars($solicitud['ubicacion'] ?? 'No especificada') ?><br>
                                <strong>Fechas:</strong> <?= htmlspecialchars($solicitud['fecha_inicio']) ?> al <?= htmlspecialchars($solicitud['fecha_fin']) ?><br>
                                <strong>Tarifa ofrecida:</strong> $<?= number_format($solicitud['tarifa'] ?? 0, 0) ?><br>
                                <hr style="border: 0; border-top: 1px solid #EAEAEA; margin: 10px 0;">
                                <em style="color: #666;"><?= nl2br(htmlspecialchars($solicitud['descripcion'] ?? '')) ?></em>
                            </p>
                        </div>

                        <!-- --- CAMBIO: botón ahora indica cuántos postulantes hay y filtra por esta solicitud --- -->
                        <div style="display: flex; gap: 10px; margin-top: 10px;">
                            <?php if ($num > 0): ?>
                                <a href="aprobar_cuidador.php?id_solicitud=<?= (int)$solicitud['id_solicitud'] ?>" style="flex: 1; text-align: center; background: #2D6A4F; color: #FFF; padding: 10px; border-radius: 8px; font-weight: 700; text-decoration: none; font-size: 0.85rem;">
                                    Ver Postulantes (<?= $num ?>)
                                </a>
                            <?php else: ?>
                                <span style="flex: 1; text-align: center; background: #F4F1EA; color: #999; padding: 10px; border-radius: 8px; font-weight: 700; font-size: 0.85rem;">
                                    Sin postulantes aún
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 50px; background: #FFFFFF; border-radius: 12px; border: 1px solid #EAEAEA;">
                    <p style="color: #666; font-size: 1rem; margin-bottom: 15px;">🍃 Aún no has publicado ninguna solicitud de cuidado.</p>
                    <a href="servicios.php" style="background: #2D6A4F; color: #FFF; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 0.9rem;">Crear mi primera solicitud</a>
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