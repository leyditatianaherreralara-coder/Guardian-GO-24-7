<?php
/**
 * Clase Cuidador
 * 
 * Gestiona las operaciones de base de datos asociadas a los cuidadores 
 * registrados en la plataforma Guardian Go 24/7 utilizando PDO.
 * 
 * @package    GuardianGo247Web
 * @subpackage Models
 * @author     Leydi Tatiana & Thomas Cortés
 * @version    1.0.0
 */

require_once __DIR__ . '/../config/conexion.php';

class Cuidador {
    
    /**
     * @var PDO Almacena la conexión activa a la base de datos.
     */
    private $db;

    /**
     * Constructor de la clase Cuidador.
     * Obtiene la instancia única de conexión mediante el patrón Singleton.
     */
    public function __construct() {
        $this->db = Conexion::obtenerConexion();
    }

    /**
     * Obtiene el listado completo de todos los cuidadores disponibles.
     * 
     * @return array Retorna un arreglo asociativo con los registros de la tabla cuidador.
     */
    public function obtenerTodos() {
        try {
            $sql = "SELECT * FROM cuidador";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Error al consultar los cuidadores: " . $e->getMessage());
        }
    }
}
?>