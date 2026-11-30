<?php
/**
 * ==============================================================================
 * Archivo: includes/header.php (o cabecera global)
 * Descripción: Cabecera unificada con detección robusta de roles de sesión.
 * Proyecto: Guardian Go 24/7
 * Autores: Leydi Tatiana Herrera y Thomas Cortés (Ficha 3186631)
 * ==============================================================================
 */

// 1. Valida si ya existe una sesión abierta en el servidor; de lo contrario, la inicializa de forma segura.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Obtiene el nombre del archivo PHP actual que el usuario está visitando en este momento.
$pagina_actual = basename($_SERVER['PHP_SELF']);

// 3. Define un arreglo con las páginas públicas que cualquier visitante puede ver sin haber iniciado sesión.
$paginas_publicas = ['index.php', 'registro.php', 'login.php', 'sobre_nosotros.php'];

// --- CONTROL DE SESIÓN UNIFICADO ---
// Busca el identificador del usuario en cualquiera de las variantes usadas por controladores o vistas.
$id_usuario_sesion = $_SESSION['usuario']['id_usuario']
                  ?? $_SESSION['id_usuario']
                  ?? $_SESSION['usuario']['id']
                  ?? $_SESSION['id']
                  ?? null;

// Determina si existe un usuario autenticado con ID válido.
$usuario_logueado = !empty($id_usuario_sesion);

// 4. Control de seguridad: Si la página actual NO es pública y el usuario no tiene una sesión activa, lo manda al login.
if (!in_array($pagina_actual, $paginas_publicas, true) && !$usuario_logueado) {
    header("Location: login.php");
    exit;
}

// 5. Recupera el nombre del usuario de manera flexible desde cualquier estructura de sesión posible.
$nombre_usuario = $_SESSION['usuario']['nombre']
                ?? $_SESSION['nombre_usuario']
                ?? $_SESSION['usuario']['nombre_usuario']
                ?? 'Usuario';

// 6. Recupera el rol de la sesión de forma robusta abarcando todas las variables posibles.
$rol_raw = $_SESSION['usuario']['rol']
        ?? $_SESSION['rol_usuario']
        ?? $_SESSION['rol']
        ?? $_SESSION['usuario']['rol_usuario']
        ?? '';

// Convierte el rol a minúsculas respetando UTF-8 antes de quitar tildes.
$rol_usuario = mb_strtolower(trim($rol_raw), 'UTF-8');

// Normaliza el rol quitando acentos para garantizar compatibilidad total ('anfitrion' o 'cuidador').
$rol_normalizado = str_replace(['ó', 'á', 'é', 'í', 'ú'], ['o', 'a', 'e', 'i', 'u'], $rol_usuario);

// Define si el usuario en sesión es cuidador o anfitrión.
$es_cuidador   = ($rol_normalizado === 'cuidador');
$es_anfitrion  = ($rol_normalizado === 'anfitrion');

// Si está en página privada pero tiene un rol no soportado (ej. admin), cierra sesión y redirige al login.
if (!in_array($pagina_actual, $paginas_publicas, true) && $usuario_logueado && !$es_cuidador && !$es_anfitrion) {
    header("Location: salir.php");
    exit;
}

// Sincroniza todas las claves de sesión para que las demás vistas lean exactamente la misma estructura.
if ($usuario_logueado) {
    $_SESSION['id_usuario'] = $id_usuario_sesion;
    $_SESSION['nombre_usuario'] = $nombre_usuario;
    $_SESSION['rol_usuario'] = $rol_normalizado;
    $_SESSION['rol'] = $rol_normalizado;
    if (!isset($_SESSION['usuario']) || !is_array($_SESSION['usuario'])) {
        $_SESSION['usuario'] = [
            'id_usuario' => $id_usuario_sesion,
            'nombre'     => $nombre_usuario,
            'rol'        => $rol_normalizado,
        ];
    } else {
        $_SESSION['usuario']['id_usuario'] = $_SESSION['usuario']['id_usuario'] ?? $id_usuario_sesion;
        $_SESSION['usuario']['nombre']     = $_SESSION['usuario']['nombre'] ?? $nombre_usuario;
        $_SESSION['usuario']['rol']        = $rol_normalizado;
    }
}

// Calcula la etiqueta legible del rol para el saludo visual.
$etiqueta_rol = $es_cuidador ? 'Cuidador' : 'Anfitrión';

// El enlace de "Inicio" redirige al panel correspondiente según el rol del usuario.
$inicio_href = $es_cuidador ? 'panel_cuidador.php' : 'panel_anfitrion.php';
?>

<!-- 7. Estilos internos exclusivos para el menú desplegable de perfil de usuario. -->
<style>
    .dropdown-perfil {
        position: relative;
        display: inline-block;
    }
    .dropdown-contenido {
        display: none;
        position: absolute;
        top: 100%;
        left: 0;
        background-color: #FFFDF9;
        min-width: 170px;
        box-shadow: 0px 8px 16px rgba(0,0,0,0.08);
        border-radius: 8px;
        border: 1px solid #EAEAEA;
        z-index: 1001;
        padding: 6px 0;
    }
    .dropdown-contenido a {
        color: #1B4332 !important;
        padding: 8px 14px;
        text-decoration: none;
        display: block;
        font-weight: 500 !important;
        font-size: 0.85rem !important;
        transition: background 0.2s ease;
    }
    .dropdown-contenido a:hover {
        background-color: #F4F1EA;
    }
    .dropdown-perfil:hover .dropdown-contenido {
        display: block;
    }
</style>

<!-- 8. Contenedor principal de la barra de navegación basado en clases CSS institucionales. -->
<header class="navbar">

    <!-- 9. Contenedor del logotipo corporativo de la plataforma. -->
    <div class="logo-container">
        <img src="../img/logo.jpg" alt="Guardian Go 24/7" class="logo-img">
        <span class="logo-text">
            GUARDIAN GO <span>24/7</span>
        </span>
    </div>

    <!-- 10. Enlaces de navegación dinámicos condicionados por el rol de sesión. -->
    <nav class="nav-links">
        <?php if ($usuario_logueado && $es_anfitrion): ?>
            <!-- Menú EXCLUSIVO para Anfitrión -->
            <a href="<?= $inicio_href ?>">Inicio</a>
            <a href="servicios.php">Solicitar Cuidado</a>
            <a href="mis_solicitudes.php">Mis Solicitudes</a>
            <a href="aprobar_cuidador.php">Aprobar Cuidadores</a>
            <a href="adopcion.php">Adopción</a>
            <a href="mensajeria.php">Mensajería</a>

        <?php elseif ($usuario_logueado && $es_cuidador): ?>
            <!-- Menú EXCLUSIVO para Cuidador -->
            <a href="<?= $inicio_href ?>">Inicio</a>
            <a href="ofertas.php">Ofertas Disponibles</a>
            <a href="mis_postulaciones.php">Mis Postulaciones</a>
            <a href="mi_perfil.php">Mi Perfil</a>
            <a href="adopcion.php">Adopción</a>
            <a href="mensajeria.php">Mensajería</a>

        <?php else: ?>
            <!-- Enlaces públicos para visitantes no autenticados -->
            <a href="index.php">Inicio</a>
            <a href="sobre_nosotros.php">Sobre Nosotros</a>
        <?php endif; ?>
    </nav>

    <!-- 11. Sección derecha de acciones, bienvenida y control de sesión del usuario. -->
    <div class="acciones-nav">
        <?php if ($usuario_logueado): ?>
            <span style="font-size: 0.88rem; color: #344E41; font-weight: 600; background: #F4F1EA; padding: 7px 14px; border-radius: 20px;">
                🐾 Hola, <?= htmlspecialchars($nombre_usuario) ?> (<?= htmlspecialchars($etiqueta_rol) ?>)
            </span>
            <a href="salir.php" class="btn-outline" style="border-color: #F5B7B1; color: #C0392B;">Salir</a>
        <?php else: ?>
            <a href="login.php" class="btn-outline">Iniciar Sesión</a>
            <a href="registro.php" class="btn-gold">Registrarse</a>
        <?php endif; ?>
    </div>
</header>