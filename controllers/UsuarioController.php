<?php
/**
 * Controlador de Usuarios y Autenticación - Guardian Go 24/7
 * Ubicación: controllers/UsuarioController.php
 */

// Inicializa o reanuda la sesión PHP para poder almacenar los datos del usuario autenticado
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Importa la clase Conexion (patrón Singleton sobre PDO)
require_once __DIR__ . '/../config/conexion.php';

// Detección robusta de HTTPS en servidores compartidos como InfinityFree (incluye proxies inversos)
$isSecure = false;
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    $isSecure = true;
} elseif (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
    $isSecure = true;
} elseif (!empty($_SERVER['HTTP_CF_VISITOR']) && strpos($_SERVER['HTTP_CF_VISITOR'], 'https') !== false) {
    $isSecure = true;
}

// Construye la URL base dinámica (funciona tanto en dominio raíz como en subcarpetas locales tipo /proyecto)
$protocolo = $isSecure ? "https" : "http";
$basePath = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
$urlBase = $protocolo . "://" . $_SERVER['HTTP_HOST'] . $basePath;

// Solo procesa el inicio de sesión si la petición proviene del formulario vía POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Limpia espacios del correo recibido; la contraseña se conserva intacta para verificar el hash
    $correo = trim($_POST['email'] ?? '');
    $contrasena = $_POST['password'] ?? '';

    // Validación básica de campos obligatorios antes de consultar la base de datos
    if (empty($correo) || empty($contrasena)) {
        header("Location: " . $urlBase . "/views/login.php?error=" . urlencode("Todos los campos son obligatorios"));
        exit();
    }

    try {
        // Obtiene la conexión PDO y consulta el usuario por correo usando sentencia preparada (evita inyección SQL)
        $db = Conexion::obtenerConexion();
        $stmt = $db->prepare("SELECT id_usuario, nombre, apellido, correo, contrasena, rol FROM usuario WHERE correo = :correo");
        $stmt->execute(['correo' => $correo]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verifica que exista el usuario y que la contraseña coincida con el hash guardado en BD
        if ($usuario && password_verify($contrasena, $usuario['contrasena'])) {
            // Elimina el hash de la contraseña del arreglo antes de guardarlo en sesión por seguridad
            unset($usuario['contrasena']);

            // Normaliza el rol a minúsculas y sin tildes para compararlo de forma uniforme
            $rolNormalizado = str_replace(
                ['á', 'é', 'í', 'ó', 'ú'],
                ['a', 'e', 'i', 'o', 'u'],
                mb_strtolower(trim($usuario['rol'] ?? ''), 'UTF-8')
            );

            // Bloquea el acceso si la cuenta tiene un rol sin panel activo en la aplicación (por ejemplo 'admin')
            if (!in_array($rolNormalizado, ['anfitrion', 'cuidador'], true)) {
                header("Location: " . $urlBase . "/views/login.php?error=" . urlencode("Rol de usuario no habilitado en la plataforma."));
                exit();
            }

            // Regenera el ID de sesión para prevenir ataques de fijación de sesión (session fixation)
            session_regenerate_id(true);
            $usuario['rol'] = $rolNormalizado;

            // Guarda las claves de sesión unificadas para que todas las vistas lean exactamente los mismos datos
            $_SESSION['usuario']        = $usuario;
            $_SESSION['id_usuario']     = $usuario['id_usuario'];
            $_SESSION['nombre_usuario'] = $usuario['nombre'];
            $_SESSION['rol_usuario']    = $rolNormalizado;
            $_SESSION['rol']            = $rolNormalizado;

            // Redirige al panel correspondiente según el rol autenticado
            if ($rolNormalizado === 'anfitrion') {
                header("Location: " . $urlBase . "/views/panel_anfitrion.php");
                exit();
            } else {
                header("Location: " . $urlBase . "/views/panel_cuidador.php");
                exit();
            }
        } else {
            // Credenciales inválidas: regresa al formulario de login con mensaje de error
            header("Location: " . $urlBase . "/views/login.php?error=" . urlencode("Correo o contraseña incorrectos"));
            exit();
        }
    } catch (Exception $e) {
        // Captura fallos de base de datos o servidor y notifica al formulario de login
        header("Location: " . $urlBase . "/views/login.php?error=" . urlencode("Error en el servidor: " . $e->getMessage()));
        exit();
    }
} else {
    // Si alguien intenta abrir el controlador directamente por GET, lo redirige al login
    header("Location: " . $urlBase . "/views/login.php");
    exit();
}
?>