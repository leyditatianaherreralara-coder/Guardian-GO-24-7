<?php
/**
 * Módulo: Servicios / Publicar Solicitud de Cuidado - Guardian Go 24/7
 * Ubicación: views/servicios.php
 * Autores: Leydi Tatiana Herrera y Thomas Cortés (Ficha 3186631)
 */

// 1. Habilita la visualización de todos los errores de PHP en pantalla para facilitar la depuración
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 2. Inicializa la sesión PHP de manera segura si aún no se encuentra activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 3. Importación del modelo de solicitudes de cuidado que gestiona la conexión centralizada mediante PDO
require_once '../models/solicitudCuidado.php';

// 4. Validación unificada de sesión y rol de anfitrión ANTES de emitir cualquier etiqueta HTML
$id_usuario_sesion = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['id_usuario'] ?? null;
$rol_raw           = $_SESSION['usuario']['rol'] ?? $_SESSION['rol_usuario'] ?? $_SESSION['rol'] ?? '';
$rol_norm          = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], mb_strtolower(trim($rol_raw), 'UTF-8'));

// Si no hay usuario autenticado, redirige al login; si no es anfitrión, lo envía al panel de cuidador
if (empty($id_usuario_sesion)) {
    header("Location: login.php");
    exit();
}
if ($rol_norm !== 'anfitrion') {
    header("Location: panel_cuidador.php");
    exit();
}

// 5. Inicializa las variables de control para los mensajes de error y éxito en la interfaz
$error = '';
$exito = '';

// 6. Comprueba si la solicitud HTTP se realizó mediante el método POST (al enviar el formulario)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 7. Captura y sanitiza los datos enviados desde el formulario de la solicitud
    $id_usuario    = $id_usuario_sesion;
    $tipo_servicio = trim($_POST['tipo_servicio'] ?? '');
    $tipo_mascota  = trim($_POST['tipo_mascota'] ?? '');
    $titulo        = trim($_POST['titulo'] ?? '');
    $descripcion   = trim($_POST['descripcion'] ?? '');
    $fecha_inicio  = $_POST['fecha_inicio'] ?? '';
    $fecha_fin     = $_POST['fecha_fin'] ?? '';
    $ubicacion     = trim($_POST['ubicacion'] ?? '');
    $presupuesto   = $_POST['presupuesto'] ?? 0;

    // --- CAMBIO 3 ---
    // Se agrega una validación extra: si por alguna razón no hay un id_usuario real
    // (por ejemplo, la sesión expiró a medio llenar el formulario), se muestra un
    // error claro en vez de dejar que la inserción falle silenciosamente o registre
    // datos con un usuario incorrecto.
    if (empty($id_usuario)) {
        $error = 'Tu sesión expiró. Por favor inicia sesión de nuevo antes de publicar.';

    // 8. Valida que ninguno de los campos obligatorios principales esté vacío
    } elseif (empty($tipo_servicio) || empty($titulo) || empty($descripcion) || empty($fecha_inicio) || empty($fecha_fin)) {
        $error = 'Por favor completa todos los campos obligatorios (*).';
    } else {
        // 9. Bloque try/catch para capturar excepciones durante la inserción en la base de datos
        try {
            // 10. Concatena el detalle libre o especie con la descripción general de la solicitud
            $detalles_completos = "Especie/Detalle: $tipo_mascota\n" . $descripcion;

            // 11. Invoca el método estático del modelo para registrar la nueva solicitud en la base de datos
            SolicitudCuidado::crear($id_usuario, $tipo_servicio, $titulo, $detalles_completos, $fecha_inicio, $fecha_fin, $ubicacion, $presupuesto);

            // 12. Asigna un mensaje de éxito si la operación se completa correctamente
            $exito = '¡Solicitud de cuidado publicada con éxito!';
        } catch (Exception $e) {
            // 13. Captura cualquier error o excepción devuelta por el modelo y la asigna a la variable de error
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<!-- 14. Define la estructura del documento HTML5 y establece el idioma español -->
<html lang="es">
<head>
    <!-- 15. Establece la codificación de caracteres a UTF-8 -->
    <meta charset="UTF-8">
    <!-- 16. Configura la escala y adaptabilidad responsiva para dispositivos móviles -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- 17. Título que se muestra en la pestaña del navegador -->
    <title>Solicitar Cuidado - Guardian Go 24/7</title>
    <!-- 18. Importación de tipografía institucional Plus Jakarta Sans desde Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <!-- 19. Enlace a la hoja de estilos general de la aplicación -->
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<!-- 20. Cuerpo de la página con color de fondo institucional claro -->
<body style="background-color: #F8F9FA;">

    <!-- Incluye la barra de navegación global dentro del body para mantener HTML válido -->
    <?php if (file_exists('header.php')) { include 'header.php'; } ?>

    <!-- 22. Contenedor principal de la vista de servicios y publicación de solicitudes -->
    <main style="margin-top: 110px; margin-bottom: 60px; display: flex; flex-direction: column; align-items: center; padding: 0 20px;">

        <!-- 23. Título principal de la sección -->
        <h1 style="color: #1B4332; font-family: 'Plus Jakarta Sans', sans-serif; font-size: 2.1rem; font-weight: 700; text-align: center; margin-bottom: 8px;">
            Publicar una nueva Solicitud de Cuidado
        </h1>
        <!-- 24. Subtítulo descriptivo para orientar al usuario -->
        <p style="text-align: center; color: #666; font-size: 0.95rem; margin-bottom: 30px;">
            Ingresa los detalles del servicio para conectar con un cuidador verificado en tu zona.
        </p>

        <!-- 25. Tarjeta contenedora del formulario de publicación -->
        <div style="background: #FFFFFF; width: 100%; max-width: 650px; padding: 35px 30px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #EAEAEA;">

            <!-- 26. Bloque condicional para mostrar la alerta visual de éxito -->
            <?php if ($exito !== ''): ?>
                <div style="background: #D4EDDA; color: #155724; padding: 12px 16px; border-radius: 8px; font-size: 0.9rem; margin-bottom: 20px; border: 1px solid #C3E6CB;">
                    <?= htmlspecialchars($exito) ?>
                </div>
            <?php endif; ?>

            <!-- 27. Bloque condicional para mostrar la alerta visual de error -->
            <?php if ($error !== ''): ?>
                <div style="background: #F8D7DA; color: #721C24; padding: 12px 16px; border-radius: 8px; font-size: 0.9rem; margin-bottom: 20px; border: 1px solid #F5C6CB; word-break: break-word;">
                    <strong>⚠️ Error:</strong> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- 28. Formulario HTML para capturar los datos de la solicitud mediante el método POST -->
            <form action="servicios.php" method="POST" style="display: flex; flex-direction: column; gap: 18px;">

                <!-- 29. Campo para el Título de la Publicación -->
                <div>
                    <label style="display: block; font-size: 0.88rem; font-weight: 600; color: #1B4332; margin-bottom: 6px;">
                        Título de la Publicación *
                    </label>
                    <input type="text" name="titulo" placeholder="Ej. Cuidado de Orquídea y Riego de Bonsái / Cuidado de Capibara" style="width: 100%; padding: 11px 14px; border-radius: 8px; border: 1px solid #CCCCCC; outline: none; font-size: 0.9rem; box-sizing: border-box;" required>
                </div>

                <!-- 30. Contenedor en cuadrícula de dos columnas para Tipo de Servicio y Especie/Detalle -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <!-- 31. Selector del Tipo de Servicio -->
                    <div>
                        <label style="display: block; font-size: 0.88rem; font-weight: 600; color: #1B4332; margin-bottom: 6px;">
                            Tipo de Servicio *
                        </label>
                        <select name="tipo_servicio" style="width: 100%; padding: 11px 14px; border-radius: 8px; border: 1px solid #CCCCCC; outline: none; font-size: 0.9rem; background: #FFF; box-sizing: border-box;" required>
                            <option value="" disabled selected>Selecciona una opción...</option>
                            <option value="Cuidado en Casa">Cuidado en mi casa (Anfitrión)</option>
                            <option value="Alojamiento">Alojamiento en casa del cuidador</option>
                            <option value="Paseos">Paseos Diarios</option>
                            <option value="Cuidado de Planta/Hogar">Cuidado de Casa y Plantas</option>
                        </select>
                    </div>

                    <!-- 32. Campo de entrada para la Especie o Detalle Libre -->
                    <div>
                        <label style="display: block; font-size: 0.88rem; font-weight: 600; color: #1B4332; margin-bottom: 6px;">
                            Especie / Detalle Libre
                        </label>
                        <input type="text" name="tipo_mascota" placeholder="Ej. Bonsái, Orquídea, Capibara, Perro..." style="width: 100%; padding: 11px 14px; border-radius: 8px; border: 1px solid #CCCCCC; outline: none; font-size: 0.9rem; box-sizing: border-box;">
                    </div>
                </div>

                <!-- 33. Contenedor en cuadrícula para las fechas de inicio y fin del servicio -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <!-- 34. Campo de Fecha de Inicio -->
                    <div>
                        <label style="display: block; font-size: 0.88rem; font-weight: 600; color: #1B4332; margin-bottom: 6px;">
                            Fecha Inicio *
                        </label>
                        <input type="date" name="fecha_inicio" style="width: 100%; padding: 11px 14px; border-radius: 8px; border: 1px solid #CCCCCC; outline: none; font-size: 0.9rem; box-sizing: border-box;" required>
                    </div>

                    <!-- 35. Campo de Fecha de Fin -->
                    <div>
                        <label style="display: block; font-size: 0.88rem; font-weight: 600; color: #1B4332; margin-bottom: 6px;">
                            Fecha Fin *
                        </label>
                        <input type="date" name="fecha_fin" style="width: 100%; padding: 11px 14px; border-radius: 8px; border: 1px solid #CCCCCC; outline: none; font-size: 0.9rem; box-sizing: border-box;" required>
                    </div>
                </div>

                <!-- 36. Contenedor en cuadrícula para Ubicación y Presupuesto -->
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 15px;">
                    <!-- 37. Campo para la Ubicación o Zona -->
                    <div>
                        <label style="display: block; font-size: 0.88rem; font-weight: 600; color: #1B4332; margin-bottom: 6px;">
                            Ubicación / Zona
                        </label>
                        <input type="text" name="ubicacion" placeholder="Ej. Villeta / Barrio Rosales, Bogotá" style="width: 100%; padding: 11px 14px; border-radius: 8px; border: 1px solid #CCCCCC; outline: none; font-size: 0.9rem; box-sizing: border-box;">
                    </div>

                    <!-- 38. Campo numérico para el Presupuesto ofrecido -->
                    <div>
                        <label style="display: block; font-size: 0.88rem; font-weight: 600; color: #1B4332; margin-bottom: 6px;">
                            Presupuesto ($)
                        </label>
                        <input type="number" name="presupuesto" placeholder="60000" style="width: 100%; padding: 11px 14px; border-radius: 8px; border: 1px solid #CCCCCC; outline: none; font-size: 0.9rem; box-sizing: border-box;">
                    </div>
                </div>

                <!-- 39. Área de texto para la Descripción Detallada e Instrucciones -->
                <div>
                    <label style="display: block; font-size: 0.88rem; font-weight: 600; color: #1B4332; margin-bottom: 6px;">
                        Descripción Detallada e Instrucciones *
                    </label>
                    <textarea name="descripcion" rows="4" placeholder="Describe los requerimientos o cuidados específicos..." style="width: 100%; padding: 11px 14px; border-radius: 8px; border: 1px solid #CCCCCC; outline: none; font-size: 0.9rem; font-family: inherit; box-sizing: border-box;" required></textarea>
                </div>

                <!-- 40. Botón principal para enviar el formulario de publicación -->
                <button type="submit" class="btn-gold" style="width: 100%; padding: 13px; border-radius: 8px; border: none; font-weight: 700; font-size: 0.98rem; cursor: pointer; margin-top: 10px;">
                    Publicar Solicitud
                </button>
            </form>
        </div>
    </main>

    <!-- 41. Pie de página institucional fijo con los créditos del proyecto -->
    <footer>
        <p>© 2026 Guardian Go 24/7. Thomas Cortes y Tatiana Herrera Ficha 3186631</p>
    </footer>

</body>
</html>