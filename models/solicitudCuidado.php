<?php
/**
 * Modelo: SolicitudCuidado
 * Proyecto: Guardian Go 24/7
 * Autores: Leydi Tatiana Herrera y Thomas Cortés (Ficha 3186631)
 */

// Importamos la clase de conexión centralizada que utiliza el patrón Singleton y PDO
require_once __DIR__ . '/../config/conexion.php';

class SolicitudCuidado {
    
    /**
     * Método estático para registrar una nueva solicitud de cuidado en la base de datos.
     * 
     * @param int    $id_usuario   Identificador del usuario que crea la solicitud.
     * @param string $tipo         Tipo de servicio seleccionado.
     * @param string $titulo       Título descriptivo de la publicación.
     * @param string $descripcion  Detalles e instrucciones del servicio.
     * @param string $fecha_inicio Fecha de inicio del servicio.
     * @param string $fecha_fin    Fecha de finalización del servicio.
     * @param string $ubicacion    Zona o ubicación geográfica.
     * @param float  $tarifa       Presupuesto o tarifa propuesta.
     * @return bool  Retorna true si la inserción fue exitosa.
     */
    public static function crear($id_usuario, $tipo, $titulo, $descripcion, $fecha_inicio, $fecha_fin, $ubicacion, $tarifa) {
        try {
            // Obtenemos la instancia única de la conexión PDO
            $db = Conexion::obtenerConexion();
            
            // Sentencia SQL utilizando parámetros nombrados para prevenir inyecciones SQL
            $sql = "INSERT INTO solicitud_cuidado (id_usuario, tipo, titulo, descripcion, fecha_inicio, fecha_fin, ubicacion, tarifa, estado) 
                    VALUES (:id_usuario, :tipo, :titulo, :descripcion, :fecha_inicio, :fecha_fin, :ubicacion, :tarifa, 'Pendiente')";
            
            // Preparamos la consulta
            $stmt = $db->prepare($sql);
            
            // Ejecutamos la consulta asociando los valores a cada parámetro
            return $stmt->execute([
                ':id_usuario'   => $id_usuario,
                ':tipo'         => $tipo,
                ':titulo'       => $titulo,
                ':descripcion'  => $descripcion,
                ':fecha_inicio' => $fecha_inicio,
                ':fecha_fin'    => $fecha_fin,
                ':ubicacion'    => $ubicacion,
                ':tarifa'       => $tarifa
            ]);
        } catch (PDOException $e) {
            // Capturamos cualquier error generado por PDO y lo relanzamos como excepción limpia
            throw new Exception("Error en la base de datos: " . $e->getMessage());
        }
    }
}
?>