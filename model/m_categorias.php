<?php
include_once("../config/c_conexion.php");

class Categorias {
    private $conexion;
    
    public function __construct($conexion) {
        $this->conexion = $conexion;
    }
    
    // Obtener todas las categorías
    public function obtenerTodas() {
        $sql = "SELECT c.id, c.nombre, c.descripcion, c.activo, 
                       COUNT(p.id) as total_productos
                FROM tbl_categorias c 
                LEFT JOIN tbl_productos p ON c.id = p.categoria_id 
                GROUP BY c.id, c.nombre, c.descripcion, c.activo
                ORDER BY c.nombre";
        $resultado = mysqli_query($this->conexion, $sql);
        $categorias = [];
        
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $categorias[] = $fila;
        }
        
        return $categorias;
    }
    
    // Obtener categorías activas
    public function obtenerActivas() {
        $sql = "SELECT id, nombre, descripcion FROM tbl_categorias WHERE activo = 1";
        $resultado = mysqli_query($this->conexion, $sql);
        $categorias = [];
        
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $categorias[] = $fila;
        }
        
        return $categorias;
    }
    
    // Obtener una categoría por ID
    public function obtenerPorId($id) {
        $sql = "SELECT id, nombre, descripcion, activo FROM tbl_categorias WHERE id = ?";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows > 0) {
            return $resultado->fetch_assoc();
        }
        
        return null;
    }
    
    // Crear una nueva categoría
    public function crear($nombre, $descripcion = null) {
        // Verificar si ya existe una categoría con el mismo nombre
        $stmt = $this->conexion->prepare("SELECT id FROM tbl_categorias WHERE nombre = ?");
        $stmt->bind_param("s", $nombre);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            return ["error" => "Ya existe una categoría con este nombre."];
        }
        
        // Insertar nueva categoría
        $stmt = $this->conexion->prepare("INSERT INTO tbl_categorias (nombre, descripcion) VALUES (?, ?)");
        $stmt->bind_param("ss", $nombre, $descripcion);
        
        if ($stmt->execute()) {
            return ["success" => "Categoría creada exitosamente.", "id" => $stmt->insert_id];
        } else {
            return ["error" => "Error al crear la categoría: " . $this->conexion->error];
        }
    }
    
    // Actualizar una categoría existente
    public function actualizar($id, $nombre, $descripcion = null, $activo = true) {
        // Verificar si ya existe otra categoría con el mismo nombre
        $stmt = $this->conexion->prepare("SELECT id FROM tbl_categorias WHERE nombre = ? AND id != ?");
        $stmt->bind_param("si", $nombre, $id);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            return ["error" => "Ya existe otra categoría con este nombre."];
        }
        
        // Actualizar categoría
        $stmt = $this->conexion->prepare("UPDATE tbl_categorias SET nombre = ?, descripcion = ?, activo = ? WHERE id = ?");
        $activoInt = $activo ? 1 : 0;
        $stmt->bind_param("ssis", $nombre, $descripcion, $activoInt, $id);
        
        if ($stmt->execute()) {
            return ["success" => "Categoría actualizada exitosamente."];
        } else {
            return ["error" => "Error al actualizar la categoría: " . $this->conexion->error];
        }
    }
    
    // Eliminar una categoría
    public function eliminar($id) {
        // Verificar si hay productos asociados a esta categoría
        $stmt = $this->conexion->prepare("SELECT COUNT(*) as total FROM tbl_productos WHERE categoria_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $fila = $resultado->fetch_assoc();
        
        if ($fila['total'] > 0) {
            return ["error" => "No se puede eliminar esta categoría porque tiene productos asociados."];
        }
        
        // Eliminar categoría
        $stmt = $this->conexion->prepare("DELETE FROM tbl_categorias WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            return ["success" => "Categoría eliminada exitosamente."];
        } else {
            return ["error" => "Error al eliminar la categoría: " . $this->conexion->error];
        }
    }
    
    // Cambiar estado de una categoría (activar/desactivar)
    public function cambiarEstado($id, $activo) {
        $activoInt = $activo ? 1 : 0;
        $stmt = $this->conexion->prepare("UPDATE tbl_categorias SET activo = ? WHERE id = ?");
        $stmt->bind_param("ii", $activoInt, $id);
        
        if ($stmt->execute()) {
            return ["success" => "Estado de la categoría actualizado exitosamente."];
        } else {
            return ["error" => "Error al actualizar el estado de la categoría: " . $this->conexion->error];
        }
    }
}
?>