<?php
require_once '../config/c_conexion.php';

class Recargas {
    private $conexion;
    
    public function __construct() {
        $this->conexion = new Conexion();
    }
    
    public function crear($usuario_id, $producto_id, $cantidad_ml, $precio_total, $notas = '') {
        try {
            $sql = "INSERT INTO tbl_recargas (usuario_id, producto_id, cantidad_ml, precio_total, notas) 
                    VALUES (?, ?, ?, ?, ?)";
            
            $stmt = $this->conexion->prepare($sql);
            $stmt->bind_param("iidds", $usuario_id, $producto_id, $cantidad_ml, $precio_total, $notas);
            
            if ($stmt->execute()) {
                return $this->conexion->insert_id;
            }
            return false;
        } catch (Exception $e) {
            error_log("Error en crear recarga: " . $e->getMessage());
            return false;
        }
    }
    
    public function obtenerTodas() {
        try {
            $sql = "SELECT r.*, u.nombre as usuario_nombre, u.apellido as usuario_apellido, 
                           p.nombre as producto_nombre, p.tipo_producto, p.precio_recarga
                    FROM tbl_recargas r
                    INNER JOIN tbl_usuarios u ON r.usuario_id = u.id
                    INNER JOIN tbl_productos p ON r.producto_id = p.id
                    ORDER BY r.fecha_recarga DESC";
            
            $result = $this->conexion->query($sql);
            $recargas = [];
            
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $recargas[] = $row;
                }
            }
            
            return $recargas;
        } catch (Exception $e) {
            error_log("Error en obtenerTodas recargas: " . $e->getMessage());
            return [];
        }
    }
    
    public function obtenerPorUsuario($usuario_id) {
        try {
            $sql = "SELECT r.*, p.nombre as producto_nombre, p.tipo_producto, p.precio_recarga
                    FROM tbl_recargas r
                    INNER JOIN tbl_productos p ON r.producto_id = p.id
                    WHERE r.usuario_id = ?
                    ORDER BY r.fecha_recarga DESC";
            
            $stmt = $this->conexion->prepare($sql);
            $stmt->bind_param("i", $usuario_id);
            $stmt->execute();
            
            $result = $stmt->get_result();
            $recargas = [];
            
            if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $recargas[] = $row;
                }
            }
            
            return $recargas;
        } catch (Exception $e) {
            error_log("Error en obtenerPorUsuario recargas: " . $e->getMessage());
            return [];
        }
    }
    
    public function obtenerPorId($id) {
        try {
            $sql = "SELECT r.*, u.nombre as usuario_nombre, u.apellido as usuario_apellido,
                           p.nombre as producto_nombre, p.tipo_producto, p.precio_recarga
                    FROM tbl_recargas r
                    INNER JOIN tbl_usuarios u ON r.usuario_id = u.id
                    INNER JOIN tbl_productos p ON r.producto_id = p.id
                    WHERE r.id = ?";
            
            $stmt = $this->conexion->prepare($sql);
            $stmt->bind_param("i", $id);
            $stmt->execute();
            
            $result = $stmt->get_result();
            
            if ($result && $result->num_rows > 0) {
                return $result->fetch_assoc();
            }
            
            return null;
        } catch (Exception $e) {
            error_log("Error en obtenerPorId recarga: " . $e->getMessage());
            return null;
        }
    }
    
    public function cambiarEstado($id, $estado) {
        try {
            $sql = "UPDATE tbl_recargas SET estado = ? WHERE id = ?";
            
            $stmt = $this->conexion->prepare($sql);
            $stmt->bind_param("si", $estado, $id);
            
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Error en cambiarEstado recarga: " . $e->getMessage());
            return false;
        }
    }
    
    public function eliminar($id) {
        try {
            $sql = "DELETE FROM tbl_recargas WHERE id = ?";
            
            $stmt = $this->conexion->prepare($sql);
            $stmt->bind_param("i", $id);
            
            return $stmt->execute();
        } catch (Exception $e) {
            error_log("Error en eliminar recarga: " . $e->getMessage());
            return false;
        }
    }
    
    public function obtenerEstadisticas() {
        try {
            $sql = "SELECT 
                        COUNT(*) as total_recargas,
                        SUM(precio_total) as ingresos_total,
                        COUNT(CASE WHEN estado = 'pendiente' THEN 1 END) as pendientes,
                        COUNT(CASE WHEN estado = 'preparando' THEN 1 END) as preparando,
                        COUNT(CASE WHEN estado = 'listo' THEN 1 END) as listos,
                        COUNT(CASE WHEN estado = 'entregado' THEN 1 END) as entregados
                    FROM tbl_recargas";
            
            $result = $this->conexion->query($sql);
            
            if ($result && $result->num_rows > 0) {
                return $result->fetch_assoc();
            }
            
            return [
                'total_recargas' => 0,
                'ingresos_total' => 0,
                'pendientes' => 0,
                'preparando' => 0,
                'listos' => 0,
                'entregados' => 0
            ];
        } catch (Exception $e) {
            error_log("Error en obtenerEstadisticas recargas: " . $e->getMessage());
            return [
                'total_recargas' => 0,
                'ingresos_total' => 0,
                'pendientes' => 0,
                'preparando' => 0,
                'listos' => 0,
                'entregados' => 0
            ];
        }
    }
}
?>