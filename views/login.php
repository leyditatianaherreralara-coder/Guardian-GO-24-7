<?php
/**
 * Módulo de Autenticación y Login - Guardian Go 24/7.
 * Ubicación: views/login.php
 * Autores: Tatiana Herrera & Thomas Cortés (Ficha 3186631).
 */

// Inicializa la sesión si aún no se encuentra activa en el navegador
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Recogemos posibles mensajes de error o éxito enviados por los controladores vía URL
$error = $_GET['error'] ?? '';
$exito = $_GET['exito'] ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Guardian Go 24/7</title>
    <!-- Importación de la tipografía corporativa Plus Jakarta Sans -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../css/estilos.css">
</head>
<body style="margin: 0; padding: 0; background-color: #FAF8F5; font-family: 'Plus Jakarta Sans', sans-serif; display: flex; flex-direction: column; min-height: 100vh;">

    <!-- Barra de navegación superior -->
    <header style="background: #FFFDF9; padding: 18px 50px; display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #EAEAEA;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <img src="../img/logo.jpg" alt="Guardian Go 24/7" style="height: 38px; object-fit: contain;">
            <span style="font-weight: 700; font-size: 1.25rem; color: #2D6A4F;">
                GUARDIAN GO <span style="color: #D4A373;">24/7</span>
            </span>
        </div>
        <a href="index.php" style="text-decoration: none; color: #2D6A4F; font-weight: 600; font-size: 0.95rem;">← Volver al Inicio</a>
    </header>

    <!-- Contenedor principal del formulario de acceso -->
    <main style="flex: 1; display: flex; align-items: center; justify-content: center; padding: 40px 20px;">
        <div style="background: #FFFDF9; padding: 40px; border-radius: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); border: 1px solid #EAE5DD; width: 100%; max-width: 420px; box-sizing: border-box;">
            
            <h1 style="color: #1B3A2B; font-size: 1.8rem; margin-top: 0; margin-bottom: 8px; text-align: center;">Iniciar Sesión</h1>
            <p style="color: #666; font-size: 0.95rem; text-align: center; margin-top: 0; margin-bottom: 30px;">Ingresa a tu cuenta de Guardian Go 24/7</p>

            <!-- Alerta visual en caso de error de autenticación -->
            <?php if (!empty($error)): ?>
                <div style="background: #FDEDEC; color: #C0392B; padding: 12px; border-radius: 12px; font-size: 0.88rem; margin-bottom: 20px; text-align: center; border: 1px solid #F5B7B1;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- Alerta visual si viene de un registro exitoso -->
            <?php if (!empty($exito) || isset($_GET['registrado'])): ?>
                <div style="background: #E8F8F5; color: #16A085; padding: 12px; border-radius: 12px; font-size: 0.88rem; margin-bottom: 20px; text-align: center; border: 1px solid #A3E4D7;">
                    <?= htmlspecialchars($exito ?: "¡Registro exitoso! Ya puedes iniciar sesión.") ?>
                </div>
            <?php endif; ?>

            <!-- Formulario que envía los datos al controlador de usuarios -->
            <form action="../controllers/UsuarioController.php" method="POST" style="display: flex; flex-direction: column; gap: 20px;">
                <div>
                    <label style="display: block; font-size: 0.9rem; font-weight: 600; color: #344E41; margin-bottom: 8px;">Correo Electrónico</label>
                    <input type="email" name="email" required style="width: 100%; padding: 12px 16px; border: 1px solid #D8D0C5; border-radius: 12px; font-size: 0.95rem; box-sizing: border-box; background: #FAF8F5; outline: none;">
                </div>

                <div>
                    <label style="display: block; font-size: 0.9rem; font-weight: 600; color: #344E41; margin-bottom: 8px;">Contraseña</label>
                    <input type="password" name="password" required style="width: 100%; padding: 12px 16px; border: 1px solid #D8D0C5; border-radius: 12px; font-size: 0.95rem; box-sizing: border-box; background: #FAF8F5; outline: none;">
                </div>

                <button type="submit" style="background: #2D6A4F; color: #FFF; border: none; padding: 14px; border-radius: 12px; font-weight: 700; font-size: 1rem; cursor: pointer; transition: background 0.2s; margin-top: 10px;">
                    Entrar
                </button>
            </form>

            <!-- ENLACE CORREGIDO: Asegura que apunte al archivo registro.php dentro de la misma carpeta de vistas -->
            <p style="text-align: center; font-size: 0.9rem; color: #666; margin-top: 25px; margin-bottom: 0;">
                ¿No tienes una cuenta? <a href="registro.php" style="color: #D4A373; font-weight: 600; text-decoration: none;">Regístrate aquí</a>
            </p>

        </div>
    </main>

    <!-- Pie de página institucional -->
    <footer style="background: #1B3A2B; color: #FFF; text-align: center; padding: 18px; width: 100%; box-sizing: border-box;">
        <p style="margin: 0; font-size: 0.85rem; color: #D8F3DC;">
            © 2026 Guardian Go 24/7. Thomas Cortes y Tatiana Herrera Ficha 3186631
        </p>
    </footer>

</body>
</html>