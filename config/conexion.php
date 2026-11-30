<?php
// Habilita la visualización de errores en pantalla para facilitar la depuración
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

/**
 * Clase Conexion
 * Implementa el patrón de diseño Singleton para gestionar una única 
 * instancia de conexión a la base de datos mediante PDO.
 */
class Conexion {
    
    // Propiedad estática para almacenar la única instancia activa de la conexión PDO
    private static $instancia = null;

    /**
     * Constructor privado
     * Evita que se pueda instanciar la clase directamente usando 'new Conexion()'
     */
    private function __construct() {
        // Bloque vacío por diseño del patrón Singleton
    }

    /**
     * Método estático para obtener la conexión
     * Crea la conexión si no existe o devuelve la ya existente
     */
    public static function obtenerConexion() {
        // Valida si la instancia de la conexión aún no ha sido creada
        if (self::$instancia === null) {
            try {
                // Dirección del servidor de base de datos remoto en InfinityFree
                $host = "sql202.infinityfree.com";
                
                // Nombre exacto de la base de datos en el panel de InfinityFree
                $dbname = "if0_42884391_Giardiango"; 
                
                // Nombre de usuario asignado por el hosting para la base de datos
                $usuario = "if0_42884391";
                
                // Contraseña de acceso a la base de datos (contraseña de tu cuenta del panel)
                $password = "1069260976aA";

                // Instancia el objeto PDO configurando el host, nombre de base de datos y codificación UTF-8
                self::$instancia = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $usuario, $password);
                
                // Configura PDO para que lance excepciones automáticamente ante cualquier fallo SQL
                self::$instancia->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
           } catch (PDOException $e) {
                // Define el código de estado HTTP 500 (Error interno del servidor)
                http_response_code(500);
                
                // Retorna un objeto JSON limpio con el error exacto para que la aplicación o Postman puedan leerlo
                echo json_encode(["message" => "Error de conexión a la base de datos: " . $e->getMessage()]);
                
                // Detiene la ejecución del script de manera segura
                exit();
           }
        }
        
        // Retorna el objeto de conexión PDO listo para usarse
        return self::$instancia;
    }
}
?>