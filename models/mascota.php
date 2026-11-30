<?php
/**
 * Clase Mascota
 * 
 * Gestiona las operaciones CRUD para las mascotas registradas 
 * por los anfitriones en la plataforma Guardian Go 24/7.
 * 
 * @package    GuardianGo247Web
 * @subpackage Models
 * @author     Leydi Tatiana & Thomas Cortés
 * @version    1.0.0
 */

require_once __DIR__ . '/../config/conexion.php';

class Mascota {
    private $db;

    public function __construct() {
        $this->db = Conexion::obtenerConexion();
    }

    /**
     * Obtiene el listado de mascotas registradas en el sistema.
     * @return array
     */
    public function obtenerMascotas() {
        try {
            $sql = "SELECT * FROM mascota";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Error al consultar mascotas: " . $e->getMessage());
        }
    }
}
?>