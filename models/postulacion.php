<?php
/**
 * Clase Postulacion
 * 
 * Controla las postulaciones de los cuidadores a las ofertas 
 * o vacantes dentro del sistema.
 * 
 * @package    GuardianGo247Web
 * @subpackage Models
 * @author     Leydi Tatiana & Thomas Cortés
 * @version    1.0.0
 */

require_once __DIR__ . '/../config/conexion.php';

class Postulacion {
    private $db;

    public function __construct() {
        $this->db = Conexion::obtenerConexion();
    }

    /**
     * Lista todas las postulaciones activas.
     * @return array
     */
    public function obtenerPostulaciones() {
        try {
            $sql = "SELECT * FROM postulacion";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Error al consultar postulaciones: " . $e->getMessage());
        }
    }
}
?>