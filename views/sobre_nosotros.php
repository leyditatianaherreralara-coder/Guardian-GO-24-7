<?php
/**
 * 1. Módulo Sobre Nosotros - Guardian Go 24/7.
 * 2. Ubicación: view/sobre_nosotros.php
 * 3. Autores: Leydi Tatiana Herrera y Thomas Cortés (Ficha 3186631).
 */

// 4. Inicia la sesión de manera segura si aún no se encuentra activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 5. Captura el nombre del usuario de la sesión si existe, de lo contrario se establece como nulo
$nombre_usuario = $_SESSION['nombre_usuario'] ?? null;
?>
<!DOCTYPE html>
<!-- 6. Declara el tipo de documento como HTML5 y define el idioma principal en español -->
<html lang="es">
<head>
    <!-- 7. Configura la codificación de caracteres estándar a UTF-8 y la adaptabilidad responsiva -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- 8. Título principal que se visualiza en la pestaña del navegador -->
    <title>Sobre Nosotros - Guardian Go 24/7</title>
    <!-- 9. Importación de la tipografía institucional Plus Jakarta Sans desde Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- 10. Enlace a la hoja de estilos general de la aplicación -->
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<!-- 11. Cuerpo de la página con estilos en línea para definir diseño flexible y colores institucionales cálidos -->
<body style="margin: 0; padding: 0; background-color: #FAF8F5; font-family: 'Plus Jakarta Sans', sans-serif; display: flex; flex-direction: column; min-height: 100vh;">

    <!-- 12. Cabecera de navegación principal con logotipo e hipervínculos -->
    <header style="background: #FFFDF9; padding: 18px 50px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #EAEAEA;">
        <!-- 13. Contenedor del logotipo institucional y marca -->
        <div style="display: flex; align-items: center; gap: 10px;">
            <img src="../img/logo.jpg" alt="Guardian Go 24/7" style="height: 38px; object-fit: contain;">
            <span style="font-weight: 700; font-size: 1.25rem; color: #2D6A4F;">
                GUARDIAN GO <span style="color: #D4A373;">24/7</span>
            </span>
        </div>
        <!-- 14. Menú de navegación de la barra superior -->
        <nav style="display: flex; gap: 30px; align-items: center;">
            <a href="index.php" style="text-decoration: none; color: #555; font-weight: 500; font-size: 0.95rem;">Inicio</a>
            <a href="sobre_nosotros.php" style="text-decoration: none; color: #2D6A4F; font-weight: 600; font-size: 0.95rem;">Sobre Nosotros</a>
        </nav>
    </header>

    <!-- 15. Contenedor principal con el texto de presentación institucional -->
    <main style="flex: 1; max-width: 900px; margin: 50px auto; padding: 0 30px; box-sizing: border-box;">
        
        <!-- 16. Tarjeta contenedora principal con bordes redondeados y sombra suave -->
        <div style="background: #FFFDF9; padding: 50px; border-radius: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); border: 1px solid #EAE5DD;">
            
            <!-- 17. Etiqueta superior decorativa de identificación del proyecto -->
            <div style="display: inline-block; background: #EAEFEA; color: #2D6A4F; padding: 6px 14px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; margin-bottom: 15px;">
                🌟 Guardian Go 24/7
            </div>

            <!-- 18. Título principal de la sección informativa -->
            <h1 style="color: #1B3A2B; font-size: 2.3rem; margin-top: 0; margin-bottom: 25px;">
                Hecho con amor por aprendices del SENA
            </h1>

            <!-- 19. Primer párrafo descriptivo con mención a los autores y programa formativo -->
            <p style="color: #555; font-size: 1.05rem; line-height: 1.7; margin-bottom: 20px;">
                Somos <strong>Tatiana Herrera</strong> y <strong>Thomas Cortés</strong>, aprendices orgullosos del programa de <em>Análisis y Desarrollo de Software</em> del <strong>SENA</strong> (Ficha <strong>3186631</strong>).
            </p>

            <!-- 20. Segundo párrafo que explica la motivación personal detrás del proyecto -->
            <p style="color: #555; font-size: 1.05rem; line-height: 1.7; margin-bottom: 20px;">
                Nuestra pasión por los animales nace de experiencias cotidianas: sabemos lo difícil que puede ser dejar el hogar o nuestras mascotas al cuidado de alguien más cuando viajamos o trabajamos largas jornadas. Esa preocupación nos motivó a crear <strong>Guardian Go 24/7</strong>, una solución tecnológica pensada para dar tranquilidad y confianza.
            </p>

            <!-- 21. Tercer párrafo que detalla el objetivo principal de la plataforma -->
            <p style="color: #555; font-size: 1.05rem; line-height: 1.7; margin-bottom: 20px;">
                Con esta aplicación buscamos conectar de manera segura, transparente y humana a familias con cuidadores verificados, ofreciendo un espacio donde el bienestar animal y la innovación tecnológica se encuentran.
            </p>

            <!-- 22. Cuarto párrafo sobre el compromiso social y profesional -->
            <p style="color: #555; font-size: 1.05rem; line-height: 1.7; margin-bottom: 35px;">
                Este proyecto refleja nuestro compromiso con la innovación social: unir el desarrollo web con el amor por los animales, para que cada familia sienta paz y seguridad al saber que sus compañeros de vida están en buenas manos.
            </p>

            <!-- 23. Contenedor de acciones con botón de retorno al inicio -->
            <div style="display: flex; gap: 15px;">
                <a href="index.php" style="text-decoration: none; background: #2D6A4F; color: #FFF; padding: 12px 24px; border-radius: 20px; font-weight: 700; font-size: 0.95rem;">
                    Volver al Inicio
                </a>
            </div>

        </div>

    </main>

    <!-- 24. Pie de página institucional fijo con los créditos y la ficha del SENA -->
    <footer style="background: #1B3A2B; color: #FFF; text-align: center; padding: 18px; width: 100%; box-sizing: border-box;">
        <p style="margin: 0; font-size: 0.85rem; color: #D8F3DC;">
            © 2026 Guardian Go 24/7. Thomas Cortes y Tatiana Herrera Ficha 3186631
        </p>
    </footer>

</body>
</html>