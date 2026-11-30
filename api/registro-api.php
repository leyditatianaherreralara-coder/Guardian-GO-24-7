<?php
// Define las cabeceras HTTP para indicar que la respuesta será un JSON con codificación de caracteres UTF-8
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// Incluye el archivo de conexión a la base de datos utilizando una ruta relativa segura
require_once __DIR__ . '/../config/conexion.php';

// Lee los datos enviados desde Postman (o el frontend) en formato JSON y los convierte a un arreglo asociativo de PHP
$inputData = json_decode(file_get_contents("php://input"), true);

// Valida si el cuerpo de la solicitud está vacío o no es un JSON válido
if (!$inputData) {
    http_response_code(400); // Código HTTP 400: Solicitud incorrecta
    echo json_encode(["message" => "Datos incompletos o formato JSON inválido"]);
    exit(); // Detiene la ejecución del script
}

// Extrae y limpia los valores del arreglo, asignando valores vacíos por defecto si no existen
$nombre = trim($inputData['nombre'] ?? '');
$apellido = trim($inputData['apellido'] ?? '');
$correo = trim($inputData['correo'] ?? '');
$contrasena = $inputData['contrasena'] ?? '';

// Normaliza el rol recibido: si viene vacío asigna 'anfitrion'; en otro caso pasa a minúsculas y quita tildes
// para que coincida exactamente con los valores permitidos del ENUM en la tabla `usuario`.
$rolRaw = trim($inputData['rol'] ?? '');
$rol = $rolRaw === ''
    ? 'anfitrion'
    : str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], mb_strtolower($rolRaw, 'UTF-8'));

// Validación de seguridad: bloquea cualquier intento de registrar 'admin' u otro rol no autorizado
if (!in_array($rol, ['anfitrion', 'cuidador'], true)) {
    http_response_code(403); // Código HTTP 403: Rol no permitido
    echo json_encode(["message" => "Rol no permitido. Solo se aceptan los roles 'anfitrion' o 'cuidador'."]);
    exit();
}

// Realiza una validación estricta para asegurar que ningún campo obligatorio esté vacío
if (empty($nombre) || empty($apellido) || empty($correo) || empty($contrasena)) {
    http_response_code(400); // Código HTTP 400: Datos obligatorios faltantes
    echo json_encode(["message" => "Todos los campos son obligatorios"]);
    exit();
}

try {
    // Obtiene la instancia única de la base de datos mediante el patrón Singleton
    $db = Conexion::obtenerConexion();

    // Prepara una consulta SQL para verificar si el correo electrónico ya se encuentra registrado
    $stmtCheck = $db->prepare("SELECT id_usuario FROM usuario WHERE correo = :correo");
    $stmtCheck->execute(['correo' => $correo]);
    
    // Si la consulta encuentra al menos un registro con ese correo, bloquea el registro
    if ($stmtCheck->rowCount() > 0) {
        http_response_code(409); // Código HTTP 409: Conflicto (duplicidad)
        echo json_encode(["message" => "El correo electrónico ya está registrado"]);
        exit();
    }

    // Cifra la contraseña de forma segura utilizando el algoritmo predeterminado de PHP (BCRYPT)
    $contrasenaHash = password_hash($contrasena, PASSWORD_DEFAULT);

    // Prepara la sentencia SQL de inserción para guardar el nuevo usuario en la base de datos
    $sql = "INSERT INTO usuario (nombre, apellido, correo, contrasena, rol) VALUES (:nombre, :apellido, :correo, :contrasena, :rol)";
    $stmt = $db->prepare($sql);
    
    // Ejecuta la consulta pasando los valores limpios y la contraseña ya cifrada
    $resultado = $stmt->execute([
        'nombre' => $nombre,
        'apellido' => $apellido,
        'correo' => $correo,
        'contrasena' => $contrasenaHash,
        'rol' => $rol
    ]);

    // Valida si la inserción fue exitosa para responder a Postman
    if ($resultado) {
        http_response_code(201); // Código HTTP 201: Creado exitosamente
        echo json_encode(["message" => "Usuario registrado exitosamente"]);
    } else {
        http_response_code(500); // Código HTTP 500: Error interno
        echo json_encode(["message" => "No se pudo registrar el usuario"]);
    }

} catch (Exception $e) {
    // Captura cualquier excepción imprevista de la base de datos o del servidor
    http_response_code(500);
    echo json_encode(["message" => "Error en el servidor: " . $e->getMessage()]);
}
?>