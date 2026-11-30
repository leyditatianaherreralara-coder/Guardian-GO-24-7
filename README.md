# Guardian Go 24/7 - Backend y Servicios Web (API REST)
**Proyecto formativo SENA** - Ficha 3186631  
**Evidencia:** GA7-220501096-AA2-EV02 / AA5-EV03  

## Autores:
- Leydi Tatiana Herrera Lara
- Thomas Cortés Parra

## Descripción del Proyecto:
Plataforma web para conectar anfitriones y cuidadores de mascotas, con módulos de registro, perfil, solicitudes, cámaras, chat y adopciones.

## Tecnologías Utilizadas:
- PHP 8 (Programación Orientada a Objetos y PDO)
- HTML5 / CSS3 / JavaScript (Diseño con Glassmorfismo y tonos crema-verde)
- MySQL / phpMyAdmin (Base de datos relacional)
- XAMPP (Servidor local Apache)

## Estructura del Proyecto:
- `api/` → Endpoints y controladores REST
- `config/` → Conexión segura a la base de datos (Patrón Singleton)
- `css/` → Estilos visuales del sitio
- `img/` → Recursos gráficos e imágenes
- `js/` → Scripts interactivos y lógica de cliente
- `models/` → Clases de negocio (`usuario.php`, `solicitudCuidado.php`, `mascota.php`, etc.)
- `views/` → Vistas PHP (formularios, paneles, chat, etc.)
- `PruebasAPI_GuardianGo247.json` → Colección de pruebas de endpoints en Postman

## Base de Datos (`guardian_go`):
Tablas principales:
- `usuario`, `perfil`, `solicitud_cuidado`, `postulacion`, `mensaje`, `camara`, `calificacion_resena`, `mascota`

## Instrucciones de Instalación y Ejecución:
1. Clonar o copiar la carpeta `GuardianGo247Web` dentro de la ruta `C:\xampp\htdocs`.
2. Iniciar los servicios de **Apache** y **MySQL** desde el panel de control de XAMPP.
3. Importar el archivo `guardian_go.sql` en **phpMyAdmin** para crear la base de datos y sus relaciones.
4. Consumir las APIs mediante Postman utilizando la colección `PruebasAPI_GuardianGo247.json`.
5. Acceder desde el navegador web a la interfaz principal:  
   `http://localhost/GuardianGo247Web/view/index.php`