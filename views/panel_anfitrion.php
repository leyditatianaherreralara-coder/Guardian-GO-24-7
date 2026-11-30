<?php
/**
 * 1. Módulo del Panel de Control para Anfitriones - Guardian Go 24/7.
 * 2. Ubicación: view/panel_anfitrion.php
 * 3. Autores: Tatiana Herrera & Thomas Cortés (Ficha 3186631).
 */

// 4. Inicia o reanuda la sesión en el servidor PHP
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 5. Verifica si el usuario ha iniciado sesión leyendo las claves unificadas; si no, redirige al login
$id_usuario_sesion = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['id_usuario'] ?? null;
if (empty($id_usuario_sesion)) {
    header("Location: login.php");
    exit();
}

// 6. Recupera el nombre de usuario y normaliza el rol (minúsculas sin tildes) para validar permisos
$nombre_usuario = $_SESSION['usuario']['nombre'] ?? $_SESSION['nombre_usuario'] ?? 'Anfitrión';
$rol_raw        = $_SESSION['usuario']['rol'] ?? $_SESSION['rol_usuario'] ?? $_SESSION['rol'] ?? '';
$rol_usuario    = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], mb_strtolower(trim($rol_raw), 'UTF-8'));

// 7. RESTRICCIÓN DE SEGURIDAD POR ROL: Solo permite anfitriones; si es cuidador lo envía a su propio panel
if ($rol_usuario !== 'anfitrion') {
    header($rol_usuario === 'cuidador' ? 'Location: panel_cuidador.php' : 'Location: login.php');
    exit();
}
?>
<!DOCTYPE html>
<!-- 8. Define el tipo de documento como HTML5 y establece el idioma en español -->
<html lang="es">
<head>
    <!-- 9. Establece la codificación de caracteres estándar a UTF-8 -->
    <meta charset="UTF-8">

    <!-- 10. Configura la escala y adaptabilidad para dispositivos móviles -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- 11. Título que aparece en la pestaña del navegador -->
    <title>Panel de Anfitrión - Guardian Go 24/7</title>

    <!-- 12. Importa la tipografía institucional Plus Jakarta Sans desde Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- 13. Vincula la hoja de estilos global del proyecto -->
    <link rel="stylesheet" href="../css/estilos.css?v=44.0">

    <!-- 14. Bloque de estilos CSS internos para animaciones y botones interactivos -->
    <style>
        /* 15. Keyframes para generar una animación suave de flotación */
        @keyframes flotarMascota {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-12px); }
            100% { transform: translateY(0px); }
        }
        /* 16. Clase que aplica la animación flotante al contenedor de la imagen */
        .contenedor-flotante {
            animation: flotarMascota 4s ease-in-out infinite;
        }

        /* 17. Estilos base del botón interactivo con puerta y mascota */
        .btn-puerta-pet {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: space-between;
            background-color: #2D6A4F;
            color: #FFF;
            padding: 10px 20px;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.9rem;
            overflow: hidden;
            transition: background 0.3s ease, transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s cubic-bezier(0.22, 1, 0.36, 1);
            min-width: 155px;
            cursor: pointer;
            box-shadow: 0 6px 20px rgba(45, 106, 79, 0.35);
        }

        /* 18. Efecto hover (cambio de color y elevación) para el botón */
        .btn-puerta-pet:hover {
            background-color: #00A86B;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 168, 107, 0.45);
        }

        /* 19. Contenedor interno de los iconos animados del botón */
        .animacion-container {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-left: 8px;
        }

        /* 20. Estilos del icono de la puerta */
        .puerta-icon {
            width: 20px;
            height: 22px;
            fill: #EAEFEA;
            transition: transform 0.3s ease;
        }

        /* 21. Estilos del icono de la mascota */
        .mascota-pet {
            width: 18px;
            height: 18px;
            fill: #D4A373;
            transform: translateX(0);
            transition: transform 0.5s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.3s ease;
        }

        /* 22. Transición de salida de la mascota al pasar el cursor sobre el botón */
        .btn-puerta-pet:hover .mascota-pet {
            transform: translateX(16px) scale(0.85);
            opacity: 0;
        }

        /* 23. Margen superior para compensar el menú fijo */
        main.contenido-panel {
            margin-top: 120px;
        }
    </style>
</head>
<!-- 24. Cuerpo de la página con estilos generales de diseño y fondo -->
<body style="margin: 0; padding: 0; background-color: #FAF8F5; font-family: 'Plus Jakarta Sans', sans-serif; display: flex; flex-direction: column; min-height: 100vh; overflow-x: hidden;">

    <!-- 25. Incluye el encabezado centralizado validando el rol de sesión -->
    <?php if (file_exists('header.php')) { include 'header.php'; } ?>

    <!-- 26. Sección principal (Hero Content) del panel de anfitrión -->
    <main class="contenido-panel" style="flex: 1; max-width: 1200px; margin-left: auto; margin-right: auto; margin-bottom: 40px; padding: 0 40px; display: flex; align-items: center; justify-content: space-between; gap: 40px; position: relative; width: 100%; box-sizing: border-box;">

        <!-- 27. Elemento gráfico SVG de fondo con línea curva punteada -->
        <svg style="position: absolute; top: 10%; left: -5%; width: 110%; height: 80%; pointer-events: none; z-index: 0;" viewBox="0 0 1000 400" fill="none">
            <path d="M50 350 Q 300 250, 500 280 T 950 150" stroke="#C2D6C6" stroke-width="2" stroke-dasharray="6 6"/>
        </svg>

        <!-- 28. Columna izquierda contenedora de textos y llamados a la acción -->
        <div style="flex: 1; max-width: 580px; position: relative; z-index: 2;">

            <!-- 29. Etiqueta superior descriptiva del módulo -->
            <div style="display: inline-flex; align-items: center; gap: 6px; background: #EAEFEA; color: #2D6A4F; padding: 6px 14px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; margin-bottom: 20px;">
                <span>🏠</span> Gestión de Hogar y Mascotas
            </div>

            <!-- 30. Título principal de impacto -->
            <h1 style="font-size: 3.2rem; font-weight: 800; color: #1B3A2B; line-height: 1.15; margin: 0 0 20px 0;">
                Encuentra cuidadores confiables para <span style="font-style: italic; font-weight: 400; color: #2D6A4F;">tu tranquilidad</span>
            </h1>

            <!-- 31. Párrafo descriptivo de la propuesta de valor -->
            <p style="font-size: 1.05rem; color: #555555; line-height: 1.6; margin-bottom: 35px;">
                Publica una solicitud de cuidado temporal y conecta con profesionales verificados listos para cuidar de tus seres queridos y de tu casa.
            </p>

            <!-- 32. Contenedor de botones de acción principales -->
            <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                <!-- 33. Botón interactivo principal para crear solicitud redirigiendo a servicios.php -->
                <a href="servicios.php" class="btn-puerta-pet" style="padding: 12px 24px; font-size: 0.95rem;">
                    <span>Crear Solicitud</span>
                    <div class="animacion-container">
                        <!-- 34. Icono vectorial de la mascota -->
                        <svg class="mascota-pet" viewBox="0 0 24 24">
                            <path d="M12,2A3,3 0 0,1 15,5V7H17A2,2 0 0,1 19,9V15A2,2 0 0,1 17,17H16V20A1,1 0 0,1 15,21H13A1,1 0 0,1 12,20V17H11V20A1,1 0 0,1 10,21H8A1,1 0 0,1 7,20V17H6A2,2 0 0,1 4,15V9A2,2 0 0,1 6,7H8V5A3,3 0 0,1 11,2H12Z"/>
                        </svg>
                        <!-- 35. Icono vectorial de la puerta -->
                        <svg class="puerta-icon" viewBox="0 0 24 24">
                            <path d="M19,3H5C3.89,3 3,3.89 3,5V19A2,2 0 0,0 5,21H19A2,2 0 0,0 21,19V5C21,3.89 20.1,3 19,3M11,5H19V19H11V5M16,11V13H18V11H16Z"/>
                        </svg>
                    </div>
                </a>

                <!-- 36. Enlace para aprobar o revisar solicitudes de cuidadores -->
                <a href="aprobar_cuidador.php" style="text-decoration: none; background-color: #D4A373; color: #FFF; font-weight: 700; font-size: 0.95rem; padding: 12px 20px; border-radius: 30px; box-shadow: 0 4px 15px rgba(212,163,115,0.3); transition: background 0.3s ease;">
                    Aprobar Cuidadores
                </a>

                <!-- 37. Enlace secundario para ver el listado general de cuidadores -->
                <a href="cuidadores.php" style="text-decoration: none; color: #2D6A4F; font-weight: 700; font-size: 0.95rem; padding: 14px 10px; border-bottom: 2px solid #2D6A4F;">
                    Ver Cuidadores
                </a>
            </div>

        </div>

        <!-- 38. Columna derecha contenedora de la imagen ilustrativa -->
        <div style="flex: 1; display: flex; justify-content: center; position: relative; z-index: 2;">
            <!-- 39. Contenedor circular con animación flotante y bordes estilizados -->
            <div class="contenedor-flotante" style="width: 420px; height: 420px; border-radius: 50%; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,0.08); border: 8px solid #FFFDF9; background: #EFECE6;">
                <!-- 40. Imagen de mascotas felices -->
                <img src="../img/gato_y_perro.jpg" alt="Mascotas felices" style="width: 100%; height: 100%; object-fit: cover;">
            </div>

            <!-- 41. Insignia flotante inferior de confianza -->
            <div style="position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%); background: #FFFFFF; padding: 12px 22px; border-radius: 30px; box-shadow: 0 8px 25px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 10px; border: 1px solid #EFECE6;">
                <span style="font-size: 1.2rem;">🛡️</span>
                <span style="font-weight: 700; font-size: 0.9rem; color: #2D6A4F;">Protección Garantizada</span>
            </div>
        </div>

    </main>

    <!-- 42. Pie de página institucional del sistema -->
    <footer style="background: #1B3A2B; color: #FFF; text-align: center; padding: 18px; width: 100%; box-sizing: border-box; margin-top: auto;">
        <!-- 43. Texto de autoría y derechos de la plataforma -->
        <p style="margin: 0; font-size: 0.85rem; color: #D8F3DC;">
            © 2026 Guardian Go 24/7. Thomas Cortes y Tatiana Herrera Ficha 3186631
        </p>
    </footer>

</body>
</html>