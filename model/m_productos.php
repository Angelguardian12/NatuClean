<?php
include_once("../config/c_conexion.php");

class Productos {
    private $conexion;
    
    public function __construct($conexion) {
        $this->conexion = $conexion;
    }
    
    // Obtener todos los productos
    public function obtenerTodos() {
        // Verificar si la tabla tiene la columna IVA
        $result = mysqli_query($this->conexion, "SHOW COLUMNS FROM tbl_productos LIKE 'iva'");
        $has_iva_column = mysqli_num_rows($result) > 0;
        
        if ($has_iva_column) {
            $sql = "SELECT p.*, c.nombre as categoria_nombre 
                    FROM tbl_productos p 
                    LEFT JOIN tbl_categorias c ON p.categoria_id = c.id 
                    ORDER BY p.id DESC";
        } else {
            $sql = "SELECT p.*, c.nombre as categoria_nombre, 12.00 as iva 
                    FROM tbl_productos p 
                    LEFT JOIN tbl_categorias c ON p.categoria_id = c.id 
                    ORDER BY p.id DESC";
        }
        
        $resultado = mysqli_query($this->conexion, $sql);
        return mysqli_fetch_all($resultado, MYSQLI_ASSOC);
    }
    
    // Obtener productos activos
    public function obtenerActivos() {
        // Verificar si la tabla tiene la columna IVA
        $result = mysqli_query($this->conexion, "SHOW COLUMNS FROM tbl_productos LIKE 'iva'");
        $has_iva_column = mysqli_num_rows($result) > 0;
        
        if ($has_iva_column) {
            $sql = "SELECT p.*, c.nombre as categoria_nombre 
                    FROM tbl_productos p 
                    LEFT JOIN tbl_categorias c ON p.categoria_id = c.id 
                    WHERE p.activo = 1 
                    ORDER BY p.nombre";
        } else {
            $sql = "SELECT p.*, c.nombre as categoria_nombre, 12.00 as iva 
                    FROM tbl_productos p 
                    LEFT JOIN tbl_categorias c ON p.categoria_id = c.id 
                    WHERE p.activo = 1 
                    ORDER BY p.nombre";
        }
        
        $resultado = mysqli_query($this->conexion, $sql);
        return mysqli_fetch_all($resultado, MYSQLI_ASSOC);
    }
    
    // Obtener productos por categoría
    public function obtenerPorCategoria($categoria_id) {
        $sql = "SELECT p.*, c.nombre as categoria_nombre 
                FROM tbl_productos p 
                LEFT JOIN tbl_categorias c ON p.categoria_id = c.id 
                WHERE p.categoria_id = ? AND p.activo = 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("i", $categoria_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $productos = [];
        
        while ($fila = $resultado->fetch_assoc()) {
            $productos[] = $fila;
        }
        
        return $productos;
    }
    
    // Obtener un producto por ID
    public function obtenerPorId($id) {
        // Verificar si la tabla tiene la columna IVA
        $result = mysqli_query($this->conexion, "SHOW COLUMNS FROM tbl_productos LIKE 'iva'");
        $has_iva_column = mysqli_num_rows($result) > 0;
        
        if ($has_iva_column) {
            $sql = "SELECT p.*, c.nombre as categoria_nombre 
                    FROM tbl_productos p 
                    LEFT JOIN tbl_categorias c ON p.categoria_id = c.id 
                    WHERE p.id = ?";
        } else {
            $sql = "SELECT p.*, c.nombre as categoria_nombre, 12.00 as iva 
                    FROM tbl_productos p 
                    LEFT JOIN tbl_categorias c ON p.categoria_id = c.id 
                    WHERE p.id = ?";
        }
        
        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows > 0) {
            return $resultado->fetch_assoc();
        }
        
        return null;
    }
    
    // Buscar productos
    public function buscar($termino) {
        $termino = "%$termino%";
        $sql = "SELECT p.*, c.nombre as categoria_nombre 
                FROM tbl_productos p 
                LEFT JOIN tbl_categorias c ON p.categoria_id = c.id 
                WHERE (p.nombre LIKE ? OR p.descripcion LIKE ?) AND p.activo = 1";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("ss", $termino, $termino);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $productos = [];
        
        while ($fila = $resultado->fetch_assoc()) {
            $productos[] = $fila;
        }
        
        return $productos;
    }
    
    // Crear un nuevo producto
    public function crear($nombre, $descripcion, $categoria_id, $precio, $stock, $stock_minimo = 5, $imagen = null) {
        // Verificar si ya existe un producto con el mismo nombre
        $stmt = $this->conexion->prepare("SELECT id FROM tbl_productos WHERE nombre = ?");
        $stmt->bind_param("s", $nombre);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            return ["error" => "Ya existe un producto con este nombre."];
        }
        
        // Verificar si la tabla tiene la columna IVA
        $result = mysqli_query($this->conexion, "SHOW COLUMNS FROM tbl_productos LIKE 'iva'");
        $has_iva_column = mysqli_num_rows($result) > 0;
        
        if ($has_iva_column) {
            // Insertar nuevo producto con IVA (usar IVA global por defecto del 12%)
            $iva_default = 12.00;
            $stmt = $this->conexion->prepare("INSERT INTO tbl_productos (nombre, descripcion, categoria_id, precio, iva, stock, stock_minimo, imagen) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssiddiis", $nombre, $descripcion, $categoria_id, $precio, $iva_default, $stock, $stock_minimo, $imagen);
        } else {
            // Insertar nuevo producto sin IVA (compatibilidad con versión anterior)
            $stmt = $this->conexion->prepare("INSERT INTO tbl_productos (nombre, descripcion, categoria_id, precio, stock, stock_minimo, imagen) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssidiis", $nombre, $descripcion, $categoria_id, $precio, $stock, $stock_minimo, $imagen);
        }
        
        if ($stmt->execute()) {
            return ["success" => "Producto creado exitosamente.", "id" => $stmt->insert_id];
        } else {
            return ["error" => "Error al crear el producto: " . $this->conexion->error];
        }
    }
    
    // Actualizar un producto existente
    public function actualizar($id, $nombre, $descripcion, $categoria_id, $precio, $stock, $stock_minimo = 5, $imagen = null, $activo = true) {
        // Verificar si ya existe otro producto con el mismo nombre
        $stmt = $this->conexion->prepare("SELECT id FROM tbl_productos WHERE nombre = ? AND id != ?");
        $stmt->bind_param("si", $nombre, $id);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            return ["error" => "Ya existe otro producto con este nombre."];
        }
        
        // Actualizar producto
        $sql = "UPDATE tbl_productos SET nombre = ?, descripcion = ?, categoria_id = ?, precio = ?, stock = ?, stock_minimo = ?, activo = ?";
        $params = [$nombre, $descripcion, $categoria_id, $precio, $stock, $stock_minimo, $activo ? 1 : 0];
        $types = "ssidiis";
        
        if ($imagen !== null) {
            $sql .= ", imagen = ?";
            $params[] = $imagen;
            $types .= "s";
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $id;
        $types .= "i";
        
        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param($types, ...$params);
        
        if ($stmt->execute()) {
            return ["success" => "Producto actualizado exitosamente."];
        } else {
            return ["error" => "Error al actualizar el producto: " . $this->conexion->error];
        }
    }
    
    // Actualizar stock de un producto
    public function actualizarStock($id, $cantidad) {
        $producto = $this->obtenerPorId($id);
        
        if (!$producto) {
            return ["error" => "Producto no encontrado."];
        }
        
        $nuevo_stock = $producto['stock'] + $cantidad;
        
        if ($nuevo_stock < 0) {
            return ["error" => "No hay suficiente stock disponible."];
        }
        
        $stmt = $this->conexion->prepare("UPDATE tbl_productos SET stock = ? WHERE id = ?");
        $stmt->bind_param("ii", $nuevo_stock, $id);
        
        if ($stmt->execute()) {
            return ["success" => "Stock actualizado exitosamente.", "nuevo_stock" => $nuevo_stock];
        } else {
            return ["error" => "Error al actualizar el stock: " . $this->conexion->error];
        }
    }
    
    // Eliminar un producto
    public function eliminar($id) {
        // Verificar si hay pedidos asociados a este producto
        $stmt = $this->conexion->prepare("SELECT COUNT(*) as total FROM tbl_detalles_pedido WHERE producto_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $fila = $resultado->fetch_assoc();
        
        if ($fila['total'] > 0) {
            return ["error" => "No se puede eliminar este producto porque tiene pedidos asociados."];
        }
        
        // Eliminar producto
        $stmt = $this->conexion->prepare("DELETE FROM tbl_productos WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            return ["success" => "Producto eliminado exitosamente."];
        } else {
            return ["error" => "Error al eliminar el producto: " . $this->conexion->error];
        }
    }
    
    // Cambiar estado de un producto (activar/desactivar)
    public function cambiarEstado($id, $activo) {
        $activoInt = $activo ? 1 : 0;
        $stmt = $this->conexion->prepare("UPDATE tbl_productos SET activo = ? WHERE id = ?");
        $stmt->bind_param("ii", $activoInt, $id);
        
        if ($stmt->execute()) {
            return ["success" => "Estado del producto actualizado exitosamente."];
        } else {
            return ["error" => "Error al actualizar el estado del producto: " . $this->conexion->error];
        }
    }
    
    // Obtener productos con stock bajo
    public function obtenerStockBajo() {
        $sql = "SELECT p.*, c.nombre as categoria_nombre 
                FROM tbl_productos p 
                LEFT JOIN tbl_categorias c ON p.categoria_id = c.id 
                WHERE p.stock <= p.stock_minimo AND p.activo = 1";
        $resultado = mysqli_query($this->conexion, $sql);
        $productos = [];
        
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $productos[] = $fila;
        }
        
        return $productos;
    }
    
    // Obtener productos recargables
    public function obtenerRecargables() {
        $sql = "SELECT p.*, c.nombre as categoria_nombre 
                FROM tbl_productos p 
                LEFT JOIN tbl_categorias c ON p.categoria_id = c.id 
                WHERE p.es_recargable = 1 AND p.activo = 1 AND p.precio_recarga IS NOT NULL";
        $resultado = mysqli_query($this->conexion, $sql);
        $productos = [];
        
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $productos[] = $fila;
        }
        
        return $productos;
    }
    
    // Aplicar IVA global a todos los productos
    public function aplicarIVAGlobal($nuevo_iva) {
        try {
            // Verificar si la tabla tiene la columna IVA
            $result = mysqli_query($this->conexion, "SHOW COLUMNS FROM tbl_productos LIKE 'iva'");
            $has_iva_column = mysqli_num_rows($result) > 0;
            
            // Iniciar transacción
            $this->conexion->autocommit(false);
            
            // Obtener todos los productos activos
            $sql_select = "SELECT id, precio FROM tbl_productos WHERE activo = 1";
            $resultado = mysqli_query($this->conexion, $sql_select);
            
            if (!$resultado) {
                throw new Exception("Error al obtener productos: " . $this->conexion->error);
            }
            
            $productos_actualizados = 0;
            
            // Actualizar cada producto
            while ($producto = mysqli_fetch_assoc($resultado)) {
                // El precio actual es el precio final (con IVA)
                $precio_final_actual = floatval($producto['precio']);
                
                // Calcular el precio base (sin IVA) asumiendo que tenía 16% de IVA
                $precio_base = $precio_final_actual / 1.16;
                
                // Calcular el nuevo precio final con el nuevo IVA
                $nuevo_precio_final = $precio_base * (1 + $nuevo_iva / 100);
                
                // Actualizar el producto
                if ($has_iva_column) {
                    // Actualizar precio e IVA si la columna existe
                    $sql_update = "UPDATE tbl_productos SET precio = ?, iva = ? WHERE id = ?";
                    $stmt = $this->conexion->prepare($sql_update);
                    
                    if (!$stmt) {
                        throw new Exception("Error al preparar consulta: " . $this->conexion->error);
                    }
                    
                    $stmt->bind_param("ddi", $nuevo_precio_final, $nuevo_iva, $producto['id']);
                } else {
                    // Solo actualizar precio si la columna IVA no existe
                    $sql_update = "UPDATE tbl_productos SET precio = ? WHERE id = ?";
                    $stmt = $this->conexion->prepare($sql_update);
                    
                    if (!$stmt) {
                        throw new Exception("Error al preparar consulta: " . $this->conexion->error);
                    }
                    
                    $stmt->bind_param("di", $nuevo_precio_final, $producto['id']);
                }
                
                if (!$stmt->execute()) {
                    throw new Exception("Error al actualizar producto ID " . $producto['id'] . ": " . $stmt->error);
                }
                
                $productos_actualizados++;
            }
            
            // Confirmar transacción
            $this->conexion->commit();
            $this->conexion->autocommit(true);
            
            return [
                "success" => "IVA aplicado correctamente a todos los productos.",
                "productos_actualizados" => $productos_actualizados,
                "nuevo_iva" => $nuevo_iva
            ];
            
        } catch (Exception $e) {
            // Revertir transacción en caso de error
            $this->conexion->rollback();
            $this->conexion->autocommit(true);
            
            return ["error" => "Error al aplicar IVA global: " . $e->getMessage()];
        }
    }
}
?>