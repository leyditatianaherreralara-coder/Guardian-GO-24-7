<?php
/**
 * 1. Módulo de Registro de Usuarios - Guardian Go 24/7.
 * 2. Ubicación: views/registro.php.
 * 3. Autores: Leydi Tatiana Herrera y Thomas Cortés (Ficha 3186631).
 */

// 4. Habilita la visualización de errores de PHP en pantalla para facilitar la depuración durante el desarrollo
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 5. Inicialización segura de la sesión PHP si no se encuentra activa previamente
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 6. Importación del archivo centralizado de conexión a la base de datos mediante PDO y obtención de la instancia
require_once '../config/conexion.php';
$conexion = Conexion::obtenerConexion(); // Objeto PDO listo para interactuar con la base de datos

// 7. Inicializa una variable vacía para almacenar posibles mensajes de error en el formulario
$error = '';

// 8. Comprueba si la solicitud al servidor se realizó mediante el método HTTP POST (al enviar el formulario de registro)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 9. Captura los datos enviados por el formulario, limpia espacios y normaliza el rol para que coincida con el ENUM de la BD
    $nombre     = trim($_POST['nombre'] ?? '');
    $apellido   = trim($_POST['apellido'] ?? '');
    $correo     = trim($_POST['correo'] ?? '');
    $rolRaw     = trim($_POST['rol'] ?? '');
    $rol        = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], mb_strtolower($rolRaw, 'UTF-8'));
    $contrasena = $_POST['contrasena'] ?? '';

    // 10. Valida que ninguno de los campos obligatorios del formulario esté vacío
    if (empty($nombre) || empty($correo) || empty($rol) || empty($contrasena)) {
        $error = 'Por favor completa todos los campos del formulario.';

    // 10b. Seguridad: bloquea cualquier intento de registrar el rol 'admin' u otro valor distinto a anfitrion/cuidador
    } elseif (!in_array($rol, ['anfitrion', 'cuidador'], true)) {
        $error = 'Tipo de usuario no permitido. Selecciona Anfitrión o Cuidador.';

    // 11. Valida que el texto ingresado en el campo de correo tenga un formato de email válido
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = 'Ingresa un correo electrónico válido.';

    } else {
        // 12. Bloque try/catch para manejar excepciones de la base de datos mediante PDO en modo ERRMODE_EXCEPTION
        try {
            // 13. Prepara una consulta SQL para verificar si el correo electrónico ya se encuentra registrado previamente
            $check = $conexion->prepare('SELECT id_usuario FROM usuario WHERE correo = ?');
            
            // 14. Ejecuta la consulta pasando el correo mediante un array de parámetros seguros
            $check->execute([$correo]);

            // 15. Recupera el resultado de la consulta para comprobar si el usuario ya existe
            $usuarioExistente = $check->fetch(PDO::FETCH_ASSOC);

            if ($usuarioExistente) {
                // 16. Si ya existe un registro con ese correo, asigna un mensaje de error
                $error = 'El correo electrónico ya se encuentra registrado.';
            } else {
                // 17. Cifra la contraseña de forma segura utilizando el algoritmo por defecto de PHP (Bcrypt)
                $passHash = password_hash($contrasena, PASSWORD_DEFAULT);

                // 18. Prepara la sentencia SQL para insertar el nuevo usuario incluyendo `apellido` (requerido NOT NULL en la tabla)
                $stmt = $conexion->prepare('INSERT INTO usuario (nombre, apellido, correo, contrasena, rol) VALUES (?, ?, ?, ?, ?)');

                // 19. Ejecuta la inserción con los datos del formulario debidamente procesados
                $stmt->execute([$nombre, $apellido, $correo, $passHash, $rol]);

                // 20. Redirige de manera limpia al usuario hacia la vista de inicio de sesión con una alerta de éxito
                header('Location: login.php?registrado=1');
                exit(); // 21. Detiene la ejecución posterior del script tras la redirección
            }
        } catch (PDOException $e) {
            // 22. Captura cualquier error de SQL o fallo en la conexión y almacena el mensaje técnico
            $error = 'Error al procesar el registro: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<!-- 23. Define el tipo de documento como HTML5 y establece el idioma principal en español -->
<html lang="es">
<head>
    <!-- 24. Establece la codificación de caracteres estándar a UTF-8 -->
    <meta charset="UTF-8">
    <!-- 25. Configura la escala y adaptabilidad para dispositivos móviles -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- 26. Título principal de la pestaña del navegador -->
    <title>Crear Cuenta - Guardian Go 24/7</title>
    <!-- 27. Importación de tipografía corporativa Plus Jakarta Sans desde Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <!-- 28. Hoja de estilos principal de la aplicación con control de versiones -->
    <link rel="stylesheet" href="../css/estilos.css?v=13.0">
</head>
<!-- 29. Cuerpo de la página con color de fondo institucional -->
<body style="background-color: #F8F9FA; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', sans-serif;">

    <?php
    /**
     * 30. Incluye dinámicamente el componente de cabecera (header) 
     * solo si el archivo físico se encuentra disponible en la misma ruta.
     */
    if (file_exists('header.php')) {
        include 'header.php';
    }
    ?>

    <!-- 31. Contenedor principal centrado para el formulario de registro de usuarios -->
    <main style="margin-top: 120px; margin-bottom: 60px; display: flex; justify-content: center; padding: 0 20px;">
        <div style="background: #FFFFFF; width: 100%; max-width: 480px; padding: 35px 30px; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #EAEAEA;">

            <!-- 32. Título principal de la tarjeta de registro -->
            <h2 style="color: #1B4332; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 1.6rem; font-weight: 700; text-align: center; margin-top: 0; margin-bottom: 8px;">
                Crear una Cuenta
            </h2>
            <p style="text-align: center; color: #666; font-size: 0.9rem; margin-top: 0; margin-bottom: 25px;">
                Únete a la red de cuidado de mascotas y hogar
            </p>

            <!-- 33. Bloque condicional para mostrar un mensaje visual en caso de existir un error -->
            <?php if ($error !== ''): ?>
                <div style="background: #F8D7DA; color: #721C24; padding: 10px 14px; border-radius: 6px; font-size: 0.85rem; margin-bottom: 20px; border: 1px solid #F5C6CB;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- 34. Formulario HTML que se envía a sí mismo mediante el método POST -->
            <form action="registro.php" method="POST" style="display: flex; flex-direction: column; gap: 18px;">

                <!-- 35. Campo de entrada para el Nombre Completo -->
                <div>
                    <label for="nombre" style="display: block; font-size: 0.88rem; font-weight: 600; color: #1B4332; margin-bottom: 6px;">
                        Nombre Completo
                    </label>
                    <input type="text" id="nombre" name="nombre" placeholder="Ej. Tatiana Herrera" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>" style="width: 100%; padding: 11px 14px; border-radius: 8px; border: 1px solid #CCCCCC; outline: none; font-size: 0.9rem; box-sizing: border-box;" required>
                </div>

                <!-- 36. Campo de entrada para el Correo Electrónico -->
                <div>
                    <label for="correo" style="display: block; font-size: 0.88rem; font-weight: 600; color: #1B4332; margin-bottom: 6px;">
                        Correo Electrónico
                    </label>
                    <input type="email" id="correo" name="correo" placeholder="correo@ejemplo.com" value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>" style="width: 100%; padding: 11px 14px; border-radius: 8px; border: 1px solid #CCCCCC; outline: none; font-size: 0.9rem; box-sizing: border-box;" required>
                </div>

                <!-- 37. Selector desplegable para definir el Tipo de Usuario o Rol -->
                <div>
                    <label for="rol" style="display: block; font-size: 0.88rem; font-weight: 600; color: #1B4332; margin-bottom: 6px;">
                        Tipo de Usuario
                    </label>
                    <select id="rol" name="rol" style="width: 100%; padding: 11px 14px; border-radius: 8px; border: 1px solid #CCCCCC; outline: none; font-size: 0.9rem; background-color: #FFFFFF; box-sizing: border-box;" required>
                        <?php /* Normaliza el valor enviado previamente por POST para mantener seleccionada la opción correcta tras un error */ ?>
                        <?php $rolPostNorm = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], mb_strtolower(trim($_POST['rol'] ?? ''), 'UTF-8')); ?>
                        <option value="" disabled <?= $rolPostNorm === '' ? 'selected' : '' ?>>Selecciona tu perfil...</option>
                        <option value="anfitrion" <?= $rolPostNorm === 'anfitrion' ? 'selected' : '' ?>>Anfitrión (Busco cuidado para mi mascota/hogar)</option>
                        <option value="cuidador" <?= $rolPostNorm === 'cuidador' ? 'selected' : '' ?>>Cuidador (Quiero ofrecer mis servicios)</option>
                    </select>
                </div>

                <!-- 38. Campo de entrada para la Contraseña -->
                <div>
                    <label for="contrasena" style="display: block; font-size: 0.88rem; font-weight: 600; color: #1B4332; margin-bottom: 6px;">
                        Contraseña
                    </label>
                    <input type="password" id="contrasena" name="contrasena" placeholder="********" style="width: 100%; padding: 11px 14px; border-radius: 8px; border: 1px solid #CCCCCC; outline: none; font-size: 0.9rem; box-sizing: border-box;" required>
                </div>

                <!-- 39. Botón principal de envío del formulario de registro -->
                <button type="submit" class="btn-gold" style="width: 100%; padding: 12px; border-radius: 8px; border: none; font-weight: 700; font-size: 0.95rem; cursor: pointer; margin-top: 10px; background: #C59B27; color: #FFF;">
                    Registrarse en Guardian Go
                </button>

                <!-- 40. Enlace de redirección hacia la interfaz de inicio de sesión si el usuario ya posee una cuenta -->
                <p style="text-align: center; margin-top: 12px; font-size: 0.88rem; color: #666;">
                    ¿Ya tienes una cuenta? <a href="login.php" style="color: #1B4332; font-weight: 700; text-decoration: none;">Ingresa aquí</a>
                </p>
            </form>
        </div>
    </main>

    <!-- 41. Pie de página institucional fijo con créditos del proyecto -->
    <footer style="background: #1B4332; color: #FFF; text-align: center; padding: 18px; width: 100%; box-sizing: border-box;">
        <p style="margin: 0; font-size: 0.85rem; color: #D1E2C4;">
            © 2026 Guardian Go 24/7. Thomas Cortes y Tatiana Herrera Ficha 3186631
        </p>
    </footer>

</body>
</html>