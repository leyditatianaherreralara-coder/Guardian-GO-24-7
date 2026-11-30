<?php
// Define las cabeceras HTTP para permitir solicitudes JSON desde el frontend o Postman
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Incluye la clase de conexión utilizando la ruta relativa segura
require_once __DIR__ . '/../config/conexion.php';

// Lee los datos enviados en formato JSON desde la solicitud y los convierte en un arreglo asociativo
$inputData = json_decode(file_get_contents("php://input"), true);

// Valida si los datos recibidos están vacíos o el JSON es inválido
if (!$inputData) {
    http_response_code(400); // Código HTTP 400: Solicitud incorrecta
    echo json_encode(["message" => "Datos incompletos o formato JSON inválido"]);
    exit();
}

// Extrae y limpia el correo y la contraseña enviados
$correo = trim($inputData['correo'] ?? '');
$contrasena = $inputData['contrasena'] ?? '';

// Verifica que los campos obligatorios no estén vacíos
if (empty($correo) || empty($contrasena)) {
    http_response_code(400); // Código HTTP 400: Campos faltantes
    echo json_encode(["message" => "El correo y la contraseña son obligatorios"]);
    exit();
}

try {
    // Obtiene la instancia única de la base de datos mediante el patrón Singleton
    $db = Conexion::obtenerConexion();

    // Prepara la consulta para buscar al usuario por su correo electrónico
    $stmt = $db->prepare("SELECT id_usuario, nombre, apellido, correo, contrasena, rol FROM usuario WHERE correo = :correo");
    $stmt->execute(['correo' => $correo]);
    
    // Almacena el resultado como un arreglo asociativo
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    // Valida si el usuario existe y si la contraseña escrita coincide con el hash cifrado de la base de datos
    if ($usuario && password_verify($contrasena, $usuario['contrasena'])) {
        
        // Inicio de sesión exitoso: eliminamos la contraseña del arreglo por seguridad antes de responder
        unset($usuario['contrasena']);

        http_response_code(200); // Código HTTP 200: OK
        echo json_encode([
            "status" => "success",
            "message" => "Inicio de sesión exitoso",
            "usuario" => $usuario // Retorna los datos del usuario y su rol para usarlos en el frontend
        ]);

    } else {
        // Si el usuario no existe o la contraseña es incorrecta
        http_response_code(401); // Código HTTP 401: No autorizado
        echo json_encode(["message" => "Correo o contraseña incorrectos"]);
    }

} catch (Exception $e) {
    // Captura cualquier error de servidor o de base de datos
    http_response_code(500);
    echo json_encode(["message" => "Error en el servidor: " . $e->getMessage()]);
}
?>