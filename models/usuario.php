<?php
/**
 * Clase Usuario
 * 
 * Modela las operaciones de lógica de datos relacionadas con los usuarios 
 * (registro, autenticación, consultas) utilizando Programación Orientada a Objetos 
 * y la conexión centralizada por PDO.
 * 
 * @package    GuardianGo247Web
 * @subpackage Models
 * @author     Leydi Tatiana & Thomas Cortés
 * @version    1.0.0
 */

require_once __DIR__ . '/../config/conexion.php';

class Usuario {
    
    /**
     * @var PDO Almacena la conexión activa a la base de datos.
     */
    private $db;

    /**
     * Constructor de la clase Usuario.
     * Inicializa la conexión usando el patrón Singleton.
     */
    public function __construct() {
        $this->db = Conexion::obtenerConexion();
    }

    /**
     * Busca un usuario por su correo electrónico para el proceso de autenticación.
     * 
     * @param string $correo Correo electrónico del usuario.
     * @return mixed Retorna un arreglo asociativo con los datos del usuario si existe, o false en caso contrario.
     */
    public function obtenerPorCorreo($correo) {
        try {
            // Nota: Usamos 'usuario' en singular tal cual está en tu base de datos
            $sql = "SELECT * FROM usuario WHERE correo = :correo";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':correo', $correo, PDO::PARAM_STR);
            $stmt->execute();
            
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Error en la consulta de usuario: " . $e->getMessage());
        }
    }
}
?>