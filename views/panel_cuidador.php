<?php
/**
 * 1. Módulo del Panel de Control para Cuidadores - Guardian Go 24/7.
 * 2. Ubicación: views/panel_cuidador.php
 * 3. Autores: Tatiana Herrera & Thomas Cortés (Ficha 3186631).
 */

// 4. Inicia o reanuda la sesión en el servidor si no hay una activa previamente.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 5. Valida sesión activa usando las claves unificadas y normaliza el rol (minúsculas sin tildes)
$id_usuario_sesion = $_SESSION['usuario']['id_usuario'] ?? $_SESSION['id_usuario'] ?? null;
$rol_raw           = $_SESSION['usuario']['rol'] ?? $_SESSION['rol_usuario'] ?? $_SESSION['rol'] ?? '';
$rol_normalizado   = str_replace(['á', 'é', 'í', 'ó', 'ú'], ['a', 'e', 'i', 'o', 'u'], mb_strtolower(trim($rol_raw), 'UTF-8'));

// Si no hay sesión válida, redirige al formulario de acceso
if (empty($id_usuario_sesion)) {
    header("Location: login.php");
    exit();
}

// Restricción por rol: si es anfitrión lo redirige a su panel; cualquier otro rol va al login
if ($rol_normalizado !== 'cuidador') {
    header($rol_normalizado === 'anfitrion' ? "Location: panel_anfitrion.php" : "Location: login.php");
    exit();
}

// 7. Recupera el nombre del usuario desde la sesión actual para mostrarlo en pantalla.
$nombre_usuario = $_SESSION['usuario']['nombre'] ?? $_SESSION['nombre_usuario'] ?? 'Cuidador';

// 8. Recupera el rol del usuario desde la sesión actual.
$rol_usuario    = $rol_normalizado;
?>
<!DOCTYPE html>
<!-- 9. Define el documento como HTML5 con idioma español. -->
<html lang="es">
<head>
    <!-- 10. Establece la codificación de caracteres a UTF-8. -->
    <meta charset="UTF-8">
    
    <!-- 11. Configura la escala para adaptabilidad en dispositivos móviles. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- 12. Título que se muestra en la pestaña del navegador. -->
    <title>Panel de Cuidador - Guardian Go 24/7</title>
    
    <!-- 13. Importa la tipografía Plus Jakarta Sans desde Google Fonts. -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- 14. Vincula la hoja de estilos global. -->
    <link rel="stylesheet" href="../css/estilos.css">

    <!-- 15. Estilos internos para la animación de flotación y el botón interactivo. -->
    <style>
        @keyframes flotarMascota {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-12px); }
            100% { transform: translateY(0px); }
        }
        .contenedor-flotante {
            animation: flotarMascota 4s ease-in-out infinite;
        }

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
            min-width: 175px;
            cursor: pointer;
            box-shadow: 0 6px 20px rgba(45, 106, 79, 0.35);
        }

        .btn-puerta-pet:hover {
            background-color: #00A86B;
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 168, 107, 0.45);
        }

        .animacion-container {
            display: flex;
            align-items: center;
            gap: 6px;
            margin-left: 8px;
        }

        .puerta-icon {
            width: 20px;
            height: 22px;
            fill: #EAEFEA;
            transition: transform 0.3s ease;
        }

        .mascota-pet {
            width: 18px;
            height: 18px;
            fill: #D4A373;
            transform: translateX(0);
            transition: transform 0.5s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.3s ease;
        }

        .btn-puerta-pet:hover .mascota-pet {
            transform: translateX(16px) scale(0.85);
            opacity: 0;
        }

        /* Compensa el alto de la barra de navegación fija incluida desde header.php */
        main.contenido-panel {
            margin-top: 120px;
        }
    </style>
</head>
<!-- 16. Estilos generales del cuerpo de la página. -->
<body style="margin: 0; padding: 0; background-color: #FAF8F5; font-family: 'Plus Jakarta Sans', sans-serif; display: flex; flex-direction: column; min-height: 100vh; overflow-x: hidden;">

    <!-- 17. Incluye la cabecera global unificada (navbar acorde al rol cuidador) -->
    <?php if (file_exists('header.php')) { include 'header.php'; } ?>

    <!-- 21. Sección principal (Hero) del Cuidador. -->
    <main class="contenido-panel" style="flex: 1; max-width: 1200px; margin-left: auto; margin-right: auto; margin-bottom: 40px; padding: 0 40px; display: flex; align-items: center; justify-content: space-between; gap: 40px; position: relative; width: 100%; box-sizing: border-box;">
        
        <!-- 22. Línea curva decorativa punteada en SVG. -->
        <svg style="position: absolute; top: 10%; left: -5%; width: 110%; height: 80%; pointer-events: none; z-index: 0;" viewBox="0 0 1000 400" fill="none">
            <path d="M50 350 Q 300 250, 500 280 T 950 150" stroke="#C2D6C6" stroke-width="2" stroke-dasharray="6 6"/>
        </svg>

        <!-- 23. Columna izquierda con contenido personalizado para cuidadores. -->
        <div style="flex: 1; max-width: 580px; position: relative; z-index: 2;">
            
            <div style="display: inline-flex; align-items: center; gap: 6px; background: #EAEFEA; color: #2D6A4F; padding: 6px 14px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; margin-bottom: 20px;">
                <span>🎓</span> Oportunidades de Cuidado
            </div>

            <h1 style="font-size: 3.2rem; font-weight: 800; color: #1B3A2B; line-height: 1.15; margin: 0 0 20px 0;">
                Tu vocación y amor por los animales en <span style="font-style: italic; font-weight: 400; color: #2D6A4F;">acción</span>
            </h1>

            <p style="font-size: 1.05rem; color: #555555; line-height: 1.6; margin-bottom: 35px;">
                Revisa las solicitudes activas de los anfitriones, postúlate para cuidar hogares y mascotas, y haz lo que más te apasiona de forma segura.
            </p>

            <!-- 24. Botones de acción principales con redirección correcta a ofertas -->
            <div style="display: flex; gap: 15px; align-items: center;">
                <a href="ofertas.php" class="btn-puerta-pet" style="padding: 12px 24px; font-size: 0.95rem;">
                    <span>Ver Ofertas</span>
                    <div class="animacion-container">
                        <svg class="mascota-pet" viewBox="0 0 24 24">
                            <path d="M12,2A3,3 0 0,1 15,5V7H17A2,2 0 0,1 19,9V15A2,2 0 0,1 17,17H16V20A1,1 0 0,1 15,21H13A1,1 0 0,1 12,20V17H11V20A1,1 0 0,1 10,21H8A1,1 0 0,1 7,20V17H6A2,2 0 0,1 4,15V9A2,2 0 0,1 6,7H8V5A3,3 0 0,1 11,2H12Z"/>
                        </svg>
                        <svg class="puerta-icon" viewBox="0 0 24 24">
                            <path d="M19,3H5C3.89,3 3,3.89 3,5V19A2,2 0 0,0 5,21H19A2,2 0 0,0 21,19V5C21,3.89 20.1,3 19,3M11,5H19V19H11V5M16,11V13H18V11H16Z"/>
                        </svg>
                    </div>
                </a>

                <a href="mensajeria.php" style="text-decoration: none; color: #2D6A4F; font-weight: 700; font-size: 0.95rem; padding: 14px 10px; border-bottom: 2px solid #2D6A4F;">
                    Abrir Mensajería
                </a>
            </div>

        </div>

        <!-- 25. Columna derecha con imagen y diseño gráfico. -->
        <div style="flex: 1; display: flex; justify-content: center; position: relative; z-index: 2;">
            <div class="contenedor-flotante" style="width: 420px; height: 420px; border-radius: 50%; overflow: hidden; box-shadow: 0 20px 40px rgba(0,0,0,0.08); border: 8px solid #FFFDF9; background: #EFECE6;">
                <img src="../img/perros_felices.jpg" alt="Cuidadores y mascotas" style="width: 100%; height: 100%; object-fit: cover;">
            </div>

            <div style="position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%); background: #FFFFFF; padding: 12px 22px; border-radius: 30px; box-shadow: 0 8px 25px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 10px; border: 1px solid #EFECE6;">
                <span style="font-size: 1.2rem;">⭐</span>
                <span style="font-weight: 700; font-size: 0.9rem; color: #2D6A4F;">Red de Cuidadores Verificados</span>
            </div>
        </div>

    </main>

    <!-- 26. Pie de página institucional del sistema. -->
    <footer style="background: #1B3A2B; color: #FFF; text-align: center; padding: 18px; width: 100%; box-sizing: border-box;">
        <p style="margin: 0; font-size: 0.85rem; color: #D8F3DC;">
            © 2026 Guardian Go 24/7. Thomas Cortes y Tatiana Herrera Ficha 3186631
        </p>
    </footer>

</body>
</html>