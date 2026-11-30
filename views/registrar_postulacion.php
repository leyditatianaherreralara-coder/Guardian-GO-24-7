<?php
/**
 * ==============================================================================
 * Archivo: registrar_postulacion.php
 * Descripción: Procesa la postulación de un cuidador a una oferta, evitando 
 * duplicados y adaptado a las columnas exactas de la tabla 'postulacion'.
 * Proyecto: Guardian Go 24/7
 * Autores: Leydi Tatiana Herrera y Thomas Cortés (Ficha 3186631)
 * ==============================================================================
 */

// 1. Iniciar la sesión de PHP de manera segura si aún no está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. Importar el archivo de conexión a la base de datos mediante una ruta relativa
require_once __DIR__ . '/../config/conexion.php';

// 3. Validación unificada de sesión y restricción de rol: solo un cuidador puede postularse a ofertas
$id_usuario = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['id_usuario'] ?? $_SESSION['id'] ?? null;
$rol_raw    = $_SESSION['usuario']['rol'] ?? $_SESSION['rol_usuario'] ?? $_SESSION['rol'] ?? '';
$rol_norm   = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], mb_strtolower(trim($rol_raw), 'UTF-8'));

// Si no está autenticado, redirige al login
if (empty($id_usuario)) {
    header("Location: login.php?error=" . urlencode("Debes iniciar sesión para postularte"));
    exit();
}

// Si es anfitrión u otro rol distinto a cuidador, lo redirige a su panel
if ($rol_norm !== 'cuidador') {
    header("Location: panel_anfitrion.php");
    exit();
}

// 5. Capturar el 'id_solicitud' enviado por la URL (GET) o por datos JSON
$id_solicitud = null;

if (isset($_GET['id_solicitud'])) {
    $id_solicitud = intval($_GET['id_solicitud']);
} else {
    $data = json_decode(file_get_contents('php://input'), true);
    $id_solicitud = $data['id_solicitud'] ?? null;
}

// 6. Validar que el ID de la solicitud sea válido antes de continuar
if (!$id_solicitud) {
    header("Location: ofertas.php?error=" . urlencode("ID de solicitud inválido."));
    exit();
}

try {
    // 7. Obtener la instancia única de la base de datos con PDO
    $db = Conexion::obtenerConexion();

    // 7b. Verifica que la solicitud exista en BD (evita violar la llave foránea) y que no sea del mismo usuario
    $checkSol = $db->prepare("SELECT id_solicitud, id_usuario FROM solicitud_cuidado WHERE id_solicitud = ?");
    $checkSol->execute([(int)$id_solicitud]);
    $solicitudObj = $checkSol->fetch(PDO::FETCH_ASSOC);

    if (!$solicitudObj) {
        header("Location: ofertas.php?error=" . urlencode("La solicitud seleccionada no existe."));
        exit();
    }
    if ((int)$solicitudObj['id_usuario'] === (int)$id_usuario) {
        header("Location: ofertas.php?error=" . urlencode("No puedes postularte a tu propia solicitud."));
        exit();
    }

    // 8. Verificar mediante una consulta si el cuidador ya se postuló previamente a esta misma oferta
    $check = $db->prepare("SELECT id_postulacion FROM postulacion WHERE id_solicitud = ? AND id_cuidador = ?");
    $check->execute([(int)$id_solicitud, (int)$id_usuario]);
    
    // 9. Si ya existe un registro previo, no se duplica y se redirige a mis postulaciones
    if ($check->rowCount() > 0) {
        header("Location: mis_postulaciones.php?mensaje=" . urlencode("Ya te encuentras postulado a esta oferta."));
        exit();
    }

    // 10. Inserta la postulación con las columnas reales de `postulacion` (`tarifa` NOT NULL = 0 y `estado` ENUM = 'pendiente')
    $sql = "INSERT INTO postulacion (id_solicitud, id_cuidador, tarifa, estado) VALUES (?, ?, 0, 'pendiente')";
    $stmt = $db->prepare($sql);
    $stmt->execute([(int)$id_solicitud, (int)$id_usuario]);

    // 11. Redirigir de manera exitosa al panel donde el cuidador administra sus postulaciones
    header("Location: mis_postulaciones.php?exito=" . urlencode("¡Postulación enviada con éxito!"));
    exit();

} catch (PDOException $e) {
    // 12. Capturar cualquier excepción de la base de datos y reportarla claramente
    header("Location: ofertas.php?error=" . urlencode("Error en base de datos: " . $e->getMessage()));
    exit();
}
?>