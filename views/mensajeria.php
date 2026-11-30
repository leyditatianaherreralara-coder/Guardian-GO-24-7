<?php
/**
 * ==============================================================================
 * Archivo: mensajeria.php
 * Descripción: Módulo de Mensajería Directa entre usuarios (Anfitriones y Adoptantes)
 * Proyecto: Guardian Go 24/7
 * Autores: Leydi Tatiana Herrera y Thomas Cortés (Ficha 3186631)
 * ==============================================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Lectura unificada del ID del usuario autenticado desde las distintas claves de sesión
$id_usuario = $_SESSION['usuario']['id_usuario']
           ?? $_SESSION['id_usuario']
           ?? $_SESSION['usuario']['id']
           ?? $_SESSION['id']
           ?? null;

// Si no existe sesión válida, bloquea el acceso y redirige al login
if (empty($id_usuario)) {
    header("Location: login.php");
    exit();
}

require_once __DIR__ . '/../config/conexion.php';

$error = '';

try {
    $db = Conexion::obtenerConexion();

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_mensaje'])) {
        $id_destinatario = $_POST['id_destinatario'] ?? null;
        $cuerpo_mensaje = trim($_POST['mensaje'] ?? '');

        if ($id_destinatario && !empty($cuerpo_mensaje)) {
            $sql_env = "INSERT INTO mensaje (id_remitente, id_destinatario, contenido, fecha_envio) VALUES (?, ?, ?, NOW())";
            $stmt_env = $db->prepare($sql_env);
            $stmt_env->execute([$id_usuario, $id_destinatario, $cuerpo_mensaje]);

            header("Location: mensajeria.php?destinatario=" . $id_destinatario);
            exit();
        } else {
            $error = "El mensaje no puede estar vacío.";
        }
    }

    // --- CAMBIO: en vez de listar TODOS los usuarios del sistema, solo se listan
    // aquellos con los que ya existe al menos un mensaje cruzado con el usuario actual. ---
    $sql_usuarios = "SELECT DISTINCT u.id_usuario, u.nombre, u.correo
                      FROM usuario u
                      INNER JOIN mensaje m
                        ON (m.id_remitente = u.id_usuario AND m.id_destinatario = ?)
                        OR (m.id_destinatario = u.id_usuario AND m.id_remitente = ?)
                      ORDER BY u.nombre ASC";
    $stmt_usuarios = $db->prepare($sql_usuarios);
    $stmt_usuarios->execute([$id_usuario, $id_usuario]);
    $usuarios_chat = $stmt_usuarios->fetchAll(PDO::FETCH_ASSOC);

    // Parámetro GET unificado `destinatario` (con respaldo en `contacto` por compatibilidad con enlaces antiguos)
    // Si la persona aún no tiene historial de chat, se añade al inicio del selector para iniciar la conversación.
    $destinatario_get = $_GET['destinatario'] ?? $_GET['contacto'] ?? null;
    if ($destinatario_get) {
        $ya_en_lista = false;
        foreach ($usuarios_chat as $u) {
            if ($u['id_usuario'] == $destinatario_get) { $ya_en_lista = true; break; }
        }
        if (!$ya_en_lista) {
            $stmt_nuevo = $db->prepare("SELECT id_usuario, nombre, correo FROM usuario WHERE id_usuario = ?");
            $stmt_nuevo->execute([$destinatario_get]);
            $nuevo_contacto = $stmt_nuevo->fetch(PDO::FETCH_ASSOC);
            if ($nuevo_contacto) {
                array_unshift($usuarios_chat, $nuevo_contacto);
            }
        }
    }

    $destinatario_seleccionado = $destinatario_get ?? ($usuarios_chat[0]['id_usuario'] ?? null);

    $info_destinatario = null;
    if ($destinatario_seleccionado) {
        $sql_dest = "SELECT id_usuario, nombre, correo FROM usuario WHERE id_usuario = ?";
        $stmt_dest = $db->prepare($sql_dest);
        $stmt_dest->execute([$destinatario_seleccionado]);
        $info_destinatario = $stmt_dest->fetch(PDO::FETCH_ASSOC);
    }

    $mensajes = [];
    if ($destinatario_seleccionado) {
        $sql_mensajes = "SELECT * FROM mensaje 
                         WHERE (id_remitente = ? AND id_destinatario = ?) 
                            OR (id_remitente = ? AND id_destinatario = ?) 
                         ORDER BY fecha_envio ASC";
        $stmt_mensajes = $db->prepare($sql_mensajes);
        $stmt_mensajes->execute([$id_usuario, $destinatario_seleccionado, $destinatario_seleccionado, $id_usuario]);
        $mensajes = $stmt_mensajes->fetchAll(PDO::FETCH_ASSOC);
    }

} catch (PDOException $e) {
    $error = "Error de base de datos: " . $e->getMessage();
}

function h($valor) {
    return htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mensajería Directa - Guardian Go 24/7</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/estilos.css?v=83.0">
    <style>
        main.contenido-panel { margin-top: 120px; }
        .chat-container { display: flex; flex-direction: column; background: #FFF; border-radius: 12px; border: 1px solid #EAEAEA; box-shadow: 0 4px 10px rgba(0,0,0,0.03); overflow: hidden; max-width: 800px; margin: 0 auto; height: 600px; }
        .chat-header { padding: 15px 20px; background: #EAF4EE; border-bottom: 1px solid #EAEAEA; display: flex; align-items: center; justify-content: space-between; }
        .chat-mensajes { flex: 1; padding: 20px; overflow-y: auto; background: #FAF8F5; display: flex; flex-direction: column; gap: 12px; }
        .burbuja { max-width: 70%; padding: 12px 16px; border-radius: 12px; font-size: 0.9rem; line-height: 1.4; word-break: break-word; }
        .burbuja.enviado { background: #2D6A4F; color: #FFF; align-self: flex-end; border-bottom-right-radius: 2px; }
        .burbuja.recibido { background: #FFF; color: #333; align-self: flex-start; border-bottom-left-radius: 2px; border: 1px solid #EAEAEA; }
        .chat-input-area { padding: 15px 20px; background: #FFF; border-top: 1px solid #EAEAEA; display: flex; gap: 10px; }
        .sin-contactos { text-align: center; padding: 60px 20px; color: #666; }
    </style>
</head>
<body style="background-color: #FAF8F5; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif; display: flex; flex-direction: column; min-height: 100vh;">

    <?php if (file_exists('header.php')) { include 'header.php'; } ?>

    <main class="contenido-panel" style="flex: 1; max-width: 900px; margin-left: auto; margin-right: auto; margin-bottom: 40px; padding: 0 20px; width: 100%; box-sizing: border-box;">

        <div style="margin-bottom: 25px; text-align: center;">
            <h2 style="color: #1B3A2B; margin: 0 0 5px 0; font-size: 2rem; font-weight: 700;">Mensajería Directa</h2>
            <p style="color: #666; font-size: 0.95rem; margin: 0;">Comunícate de forma segura con anfitriones, cuidadores o adoptantes.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div style="background: #F8D7DA; color: #721C24; padding: 12px; border-radius: 8px; text-align: center; margin-bottom: 20px; font-size: 0.9rem;"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (empty($usuarios_chat)): ?>
            <div class="chat-container" style="height: auto;">
                <div class="sin-contactos">
                    🌿 Aún no tienes conversaciones activas.<br>
                    Cuando alguien te escriba, o cuando aceptes/contactes a un cuidador o anfitrión, aparecerá aquí.
                </div>
            </div>
        <?php else: ?>
        <div class="chat-container">

            <div class="chat-header">
                <form method="GET" action="mensajeria.php" style="display: flex; align-items: center; gap: 10px; width: 100%;">
                    <label for="destinatario" style="font-weight: 700; color: #1B3A2B; font-size: 0.9rem; white-space: nowrap;">Conversar con:</label>
                    <select name="destinatario" id="destinatario" onchange="this.form.submit()" style="flex: 1; padding: 8px 12px; border-radius: 8px; border: 1px solid #CCC; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 0.9rem;">
                        <?php foreach ($usuarios_chat as $u): ?>
                            <option value="<?= $u['id_usuario'] ?>" <?= ($destinatario_seleccionado == $u['id_usuario']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($u['nombre']) ?> (<?= htmlspecialchars($u['correo']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <div class="chat-mensajes" id="contenedorMensajes">
                <?php if (empty($mensajes)): ?>
                    <div style="text-align: center; color: #777; margin: auto; font-size: 0.9rem;">
                        🌿 No hay mensajes previos con este usuario. ¡Inicia la conversación!
                    </div>
                <?php else: ?>
                    <?php foreach ($mensajes as $msg): ?>
                        <?php $es_mio = ($msg['id_remitente'] == $id_usuario); ?>
                        <div class="burbuja <?= $es_mio ? 'enviado' : 'recibido' ?>">
                            <?= nl2br(htmlspecialchars($msg['contenido'])) ?>
                            <div style="font-size: 0.65rem; text-align: right; margin-top: 4px; opacity: 0.8;">
                                <?= date('d/m/Y H:i', strtotime($msg['fecha_envio'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($destinatario_seleccionado): ?>
                <form action="mensajeria.php?destinatario=<?= $destinatario_seleccionado ?>" method="POST" class="chat-input-area">
                    <input type="hidden" name="id_destinatario" value="<?= $destinatario_seleccionado ?>">
                    <input type="text" name="mensaje" placeholder="Escribe tu mensaje aquí..." required autocomplete="off" value="<?= h($_GET['asunto'] ?? '') ?>" style="flex: 1; padding: 12px; border-radius: 8px; border: 1px solid #DDD; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 0.9rem;">
                    <button type="submit" name="enviar_mensaje" style="background: #2D6A4F; color: #FFF; border: none; padding: 0 20px; border-radius: 8px; font-weight: 700; cursor: pointer; font-size: 0.9rem;">Enviar</button>
                </form>
            <?php endif; ?>
        </div>
        <?php endif; ?>

    </main>

    <script>
        const contenedor = document.getElementById('contenedorMensajes');
        if (contenedor) {
            contenedor.scrollTop = contenedor.scrollHeight;
        }
    </script>

    <footer style="background: #1B3A2B; color: #FFF; text-align: center; padding: 18px; width: 100%; box-sizing: border-box; margin-top: auto;">
        <p style="margin: 0; font-size: 0.85rem; color: #D8F3DC;">
            © 2026 Guardian Go 24/7. Thomas Cortes y Tatiana Herrera Ficha 3186631
        </p>
    </footer>

</body>
</html>