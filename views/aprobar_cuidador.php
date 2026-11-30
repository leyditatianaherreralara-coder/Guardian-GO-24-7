<?php
/**
 * ==============================================================================
 * Archivo: views/aprobar_cuidador.php
 * Descripción: El anfitrión ve los postulantes de UNA solicitud específica,
 * incluyendo su hoja de vida, y los aprueba o rechaza.
 * Proyecto: Guardian Go 24/7
 * Autores: Leydi Tatiana Herrera y Thomas Cortés (Ficha 3186631)
 * ==============================================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/conexion.php';
$pdo = Conexion::obtenerConexion();

// Lectura unificada de sesión y normalización del rol (solo anfitriones pueden aprobar cuidadores)
$id_anfitrion = $_SESSION['usuario']['id_usuario']
             ?? $_SESSION['id_usuario']
             ?? $_SESSION['usuario']['id']
             ?? null;

$rol_raw  = $_SESSION['usuario']['rol'] ?? $_SESSION['rol_usuario'] ?? $_SESSION['rol'] ?? '';
$rol_norm = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], mb_strtolower(trim($rol_raw), 'UTF-8'));

// Si no hay sesión activa, redirige al login
if (empty($id_anfitrion)) {
    header("Location: login.php");
    exit();
}

// Si un cuidador intenta entrar por URL, lo redirige a su panel
if ($rol_norm !== 'anfitrion') {
    header("Location: panel_cuidador.php");
    exit();
}

// Toma y valida el parámetro GET `id_solicitud` como entero positivo (si no llega, será null)
$id_solicitud = isset($_GET['id_solicitud']) && is_numeric($_GET['id_solicitud']) ? (int)$_GET['id_solicitud'] : null;

$solicitud_actual = null;
$solicitudes_anfitrion = [];
$postulaciones = [];

if ($id_solicitud) {
    // Seguridad contra IDOR: verifica antes de leer o actualizar que la solicitud pertenezca al anfitrión logueado
    $stmt_sol = $pdo->prepare("SELECT id_solicitud, titulo FROM solicitud_cuidado WHERE id_solicitud = :id AND id_usuario = :id_anfitrion");
    $stmt_sol->execute([':id' => $id_solicitud, ':id_anfitrion' => $id_anfitrion]);
    $solicitud_actual = $stmt_sol->fetch(PDO::FETCH_ASSOC);

    // Si la solicitud no existe o es de otro usuario, vuelve a Mis Solicitudes
    if (!$solicitud_actual) {
        header("Location: mis_solicitudes.php");
        exit();
    }

    // Procesamiento POST de Aceptar / Rechazar usando exactamente los valores del ENUM (`aceptada`, `rechazada`)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'], $_POST['id_postulacion'])) {
        $nuevo_estado   = strtolower(trim($_POST['accion']));
        $id_postulacion = (int)$_POST['id_postulacion'];

        // Valida lista blanca del ENUM para evitar estados vacíos o inválidos en MySQL
        if (in_array($nuevo_estado, ['aceptada', 'rechazada'], true)) {
            // Verifica que la postulación pertenezca efectivamente a la solicitud ya validada del anfitrión
            $check_existe = $pdo->prepare(
                "SELECT p.id_postulacion
                 FROM postulacion p
                 WHERE p.id_postulacion = :id AND p.id_solicitud = :id_solicitud"
            );
            $check_existe->execute([':id' => $id_postulacion, ':id_solicitud' => $id_solicitud]);

            if ($check_existe->fetch()) {
                // Actualiza el estado en BD asegurando el filtro doble por `id_postulacion` e `id_solicitud`
                $sql_update = "UPDATE postulacion SET estado = :estado WHERE id_postulacion = :id AND id_solicitud = :id_solicitud";
                $stmt_up = $pdo->prepare($sql_update);
                $stmt_up->execute([
                    ':estado'       => $nuevo_estado,
                    ':id'           => $id_postulacion,
                    ':id_solicitud' => $id_solicitud
                ]);

                // Si se aceptó al cuidador, abre directamente el chat en mensajería usando el parámetro unificado `destinatario`
                if ($nuevo_estado === 'aceptada' && !empty($_POST['id_cuidador'])) {
                    header("Location: mensajeria.php?destinatario=" . urlencode($_POST['id_cuidador']));
                    exit();
                }

                // Redirección PRG (Post-Redirect-Get) tras rechazar para evitar reenvío del formulario al recargar
                header("Location: aprobar_cuidador.php?id_solicitud=" . $id_solicitud . "&exito=1");
                exit();
            }
        }

        header("Location: aprobar_cuidador.php?id_solicitud=" . $id_solicitud);
        exit();
    }

    // Consulta las postulaciones pendientes de esta solicitud junto con los datos de perfil y hoja de vida del cuidador
    $sql = "SELECT p.id_postulacion, p.id_cuidador, p.tarifa, p.mensaje, p.estado,
                   u.nombre AS cuidador_nombre, u.apellido AS cuidador_apellido,
                   u.telefono, u.experiencia, u.hoja_de_vida AS formacion,
                   u.foto, u.archivo_pdf
            FROM postulacion p
            JOIN usuario u ON p.id_cuidador = u.id_usuario
            WHERE p.id_solicitud = :id_solicitud
              AND (p.estado IS NULL OR TRIM(p.estado) = '' OR LOWER(p.estado) = 'pendiente')";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id_solicitud' => $id_solicitud]);
    $postulaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Flujo sin `id_solicitud` (cuando se entra desde el menú superior o el botón del panel):
    // consulta las solicitudes del anfitrión con el conteo de postulantes pendientes para elegir una
    $stmt_list = $pdo->prepare(
        "SELECT sc.id_solicitud, sc.titulo, sc.tipo, sc.fecha_inicio, sc.fecha_fin,
                (SELECT COUNT(*) FROM postulacion p
                 WHERE p.id_solicitud = sc.id_solicitud
                   AND (p.estado IS NULL OR TRIM(p.estado) = '' OR LOWER(p.estado) = 'pendiente')) AS num_postulantes
         FROM solicitud_cuidado sc
         WHERE sc.id_usuario = :id_anfitrion
         ORDER BY sc.id_solicitud DESC"
    );
    $stmt_list->execute([':id_anfitrion' => $id_anfitrion]);
    $solicitudes_anfitrion = $stmt_list->fetchAll(PDO::FETCH_ASSOC);
}

function h($valor) {
    return htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8');
}

// Misma carpeta que usa mi_perfil.php para guardar fotos y PDFs.
$ruta_uploads = '../uploads/';
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Postulantes - Guardian Go 24/7</title>
    <link rel="stylesheet" href="../css/estilos.css">
    <style>
        body { font-family: 'Plus Jakarta Sans', Arial, sans-serif; background-color: #FAF8F5; margin: 0; padding: 0; }
        .container { max-width: 1100px; margin: 140px auto 40px auto; padding: 0 20px; }
        .container > h2 { color: #1B3A2B; margin-bottom: 4px; font-weight: 700; }
        .subtitulo { color: #666; margin-bottom: 24px; }

        .alert-exito { background-color: #D8F3DC; color: #1B4332; padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-weight: 600; }

        .grid-postulaciones {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .card-postulacion {
            background: #fff;
            border-radius: 14px;
            padding: 22px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            display: flex;
            flex-direction: column;
        }

        .badge-servicio {
            display: inline-block;
            background: #D8F3DC;
            color: #1B4332;
            font-size: 12px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 999px;
            margin-bottom: 12px;
            width: fit-content;
        }

        .card-postulacion h3 { color: #1B3A2B; font-size: 17px; margin: 0 0 14px 0; line-height: 1.3; }

        .dato-fila { display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 8px; color: #333; }
        .dato-fila strong { color: #1B4332; }

        .mensaje-postulante {
            background: #F4F1EA;
            border-radius: 8px;
            padding: 10px 12px;
            font-size: 13px;
            color: #555;
            font-style: italic;
            margin: 10px 0 12px 0;
            min-height: 20px;
        }

        .link-hoja-vida {
            display: flex;
            align-items: center;
            gap: 6px;
            background: #EAEFEA;
            color: #2D6A4F;
            font-size: 13px;
            font-weight: 700;
            padding: 9px 12px;
            border-radius: 8px;
            text-decoration: none;
            margin-bottom: 14px;
        }
        .link-hoja-vida:hover { background: #D8F3DC; }

        .sin-hoja-vida { font-size: 12px; color: #999; font-style: italic; margin-bottom: 14px; }

        .acciones-postulacion { display: flex; gap: 10px; margin-top: auto; }

        .btn-aceptar, .btn-rechazar {
            flex: 1; border: none; padding: 10px 0; border-radius: 8px; cursor: pointer;
            font-weight: 600; font-size: 14px; transition: background-color 0.2s ease;
        }
        .btn-aceptar { background-color: #2D6A4F; color: white; }
        .btn-aceptar:hover { background-color: #00A86B; }
        .btn-rechazar { background-color: #E76F51; color: white; }
        .btn-rechazar:hover { background-color: #D90429; }

        .empty-msg { color: #666; font-style: italic; text-align: center; padding: 40px 0; }
        .volver-link { display: inline-block; margin-top: 28px; color: #2D6A4F; font-weight: 600; text-decoration: none; }
    </style>
</head>
<body>

    <?php if (file_exists('header.php')) { include 'header.php'; } ?>

    <div class="container">
        <?php if (!$id_solicitud): ?>
            <!-- Vista intermedia cuando se accede sin ?id_solicitud=...: guía al anfitrión a elegir una solicitud -->
            <h2>Aprobar Cuidadores</h2>
            <p class="subtitulo">Selecciona una de tus solicitudes publicadas para revisar y aprobar a los cuidadores postulados.</p>

            <?php if (count($solicitudes_anfitrion) > 0): ?>
                <div class="grid-postulaciones">
                    <?php foreach ($solicitudes_anfitrion as $sol): ?>
                        <?php $pend = (int)($sol['num_postulantes'] ?? 0); ?>
                        <div class="card-postulacion">
                            <span class="badge-servicio"><?= h($sol['tipo'] ?? 'Servicio') ?></span>
                            <h3><?= h($sol['titulo'] ?? ('Solicitud #' . $sol['id_solicitud'])) ?></h3>
                            <p style="font-size:13px; color:#666; margin:0 0 14px 0;">
                                <?= h($sol['fecha_inicio']) ?> al <?= h($sol['fecha_fin']) ?><br>
                                <strong>Postulantes pendientes:</strong> <?= $pend ?>
                            </p>
                            <!-- Enlace directo hacia aprobar_cuidador.php con el id_solicitud seleccionado -->
                            <a href="aprobar_cuidador.php?id_solicitud=<?= (int)$sol['id_solicitud'] ?>" class="btn-aceptar" style="text-align:center; text-decoration:none; display:block; margin-top:auto;">
                                <?= $pend > 0 ? "Revisar Postulantes ($pend)" : "Ver Solicitud" ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-msg">Aún no tienes solicitudes publicadas. Crea una solicitud para recibir postulaciones.</p>
            <?php endif; ?>

            <a href="mis_solicitudes.php" class="volver-link">← Ir a Mis Solicitudes</a>
        <?php else: ?>
            <!-- Vista de postulantes para la solicitud seleccionada -->
            <h2>Postulantes para: <?= h($solicitud_actual['titulo']) ?></h2>
            <p class="subtitulo">Revisa el perfil y la hoja de vida de cada cuidador antes de decidir.</p>

            <?php if (isset($_GET['exito']) && $_GET['exito'] == 1): ?>
                <div class="alert-exito">La postulación ha sido actualizada correctamente.</div>
            <?php endif; ?>

            <?php if (count($postulaciones) > 0): ?>
                <div class="grid-postulaciones">
                    <?php foreach ($postulaciones as $row): ?>
                        <div class="card-postulacion">
                            <div style="display:flex; align-items:center; gap:12px; margin-bottom:14px;">
                                <div style="width:48px; height:48px; border-radius:50%; background:#D8F3DC; display:flex; align-items:center; justify-content:center; overflow:hidden; border:2px solid #2D6A4F; flex-shrink:0;">
                                    <?php if (!empty($row['foto'])): ?>
                                        <img src="<?= h($ruta_uploads . $row['foto']) ?>" alt="Foto" style="width:100%; height:100%; object-fit:cover;">
                                    <?php else: ?>
                                        <span>👤</span>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <h3 style="margin:0;"><?= h(trim($row['cuidador_nombre'] . ' ' . $row['cuidador_apellido'])) ?></h3>
                                    <?php if (!empty($row['telefono'])): ?>
                                        <span style="font-size:12px; color:#888;">📞 <?= h($row['telefono']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="dato-fila">
                                <span>Tarifa propuesta</span>
                                <strong>$<?= number_format((float)$row['tarifa'], 0) ?></strong>
                            </div>

                            <?php if (!empty($row['experiencia'])): ?>
                                <div class="mensaje-postulante" style="font-style: normal;">
                                    <strong style="display:block; font-size:11px; text-transform:uppercase; color:#888; margin-bottom:4px;">Experiencia</strong>
                                    <?= nl2br(h($row['experiencia'])) ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($row['mensaje']): ?>
                                <div class="mensaje-postulante">
                                    <?= h($row['mensaje']) ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($row['archivo_pdf'])): ?>
                                <a href="<?= h($ruta_uploads . $row['archivo_pdf']) ?>" target="_blank" class="link-hoja-vida">
                                    📄 Ver Hoja de Vida (PDF)
                                </a>
                            <?php else: ?>
                                <p class="sin-hoja-vida">Este cuidador no ha subido su hoja de vida en PDF.</p>
                            <?php endif; ?>

                            <!-- Los valores 'aceptada' y 'rechazada' coinciden exactamente con el ENUM `postulacion.estado` -->
                            <form action="aprobar_cuidador.php?id_solicitud=<?= (int)$id_solicitud ?>" method="POST" class="acciones-postulacion">
                                <input type="hidden" name="id_postulacion" value="<?= h($row['id_postulacion']) ?>">
                                <input type="hidden" name="id_cuidador" value="<?= h($row['id_cuidador']) ?>">
                                <button type="submit" name="accion" value="aceptada" class="btn-aceptar">Aceptar</button>
                                <button type="submit" name="accion" value="rechazada" class="btn-rechazar">Rechazar</button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="empty-msg">No hay postulantes pendientes para esta solicitud.</p>
            <?php endif; ?>

            <a href="mis_solicitudes.php" class="volver-link">← Volver a Mis Solicitudes</a>
        <?php endif; ?>
    </div>
</body>
</html>