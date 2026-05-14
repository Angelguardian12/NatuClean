<?php
include_once("../config/c_conexion.php");

class Carrito {
    private $conexion;
    
    public function __construct($conexion) {
        $this->conexion = $conexion;
    }
    
    // Obtener carrito del usuario
    public function obtenerCarrito($usuario_id) {
        try {
            // Consulta para obtener los items del carrito con información del producto
            $query = "SELECT c.id, c.usuario_id, c.producto_id, c.cantidad, c.fecha_agregado, 
                     p.nombre as producto_nombre, p.precio, p.imagen, p.descripcion, 
                     cat.nombre as categoria_nombre 
                     FROM carrito c 
                     INNER JOIN productos p ON c.producto_id = p.id 
                     INNER JOIN categorias cat ON p.categoria_id = cat.id 
                     WHERE c.usuario_id = ? 
                     ORDER BY c.fecha_agregado DESC";
            
            $stmt = $this->conexion->prepare($query);
            $stmt->bind_param("i", $usuario_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            $items = [];
            $total = 0;
            
            while ($row = $resultado->fetch_assoc()) {
                // Calcular subtotal
                $subtotal = $row['precio'] * $row['cantidad'];
                $total += $subtotal;
                
                // Agregar información del item
                $items[] = [
                    'id' => $row['id'],
                    'producto_id' => $row['producto_id'],
                    'producto_nombre' => $row['producto_nombre'],
                    'precio' => $row['precio'],
                    'cantidad' => $row['cantidad'],
                    'subtotal' => $subtotal,
                    'imagen' => $row['imagen'],
                    'descripcion' => $row['descripcion'],
                    'categoria' => $row['categoria_nombre'],
                    'fecha_agregado' => $row['fecha_agregado']
                ];
            }
            
            // Retornar información del carrito
            return [
                'items' => $items,
                'total' => $total,
                'cantidad_items' => count($items)
            ];
            
        } catch (Exception $e) {
            return ["error" => "Error al obtener el carrito: " . $e->getMessage()];
        }
    }
    
    // Agregar producto al carrito
    public function agregarProducto($usuario_id, $producto_id, $cantidad) {
        try {
            // Verificar si el producto existe y está activo
            $query = "SELECT id, stock FROM productos WHERE id = ? AND activo = 1";
            $stmt = $this->conexion->prepare($query);
            $stmt->bind_param("i", $producto_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($resultado->num_rows === 0) {
                return ["error" => "El producto no existe o no está disponible."];
            }
            
            $producto = $resultado->fetch_assoc();
            
            // Verificar si hay suficiente stock
            if ($producto['stock'] < $cantidad) {
                return ["error" => "No hay suficiente stock disponible. Stock actual: " . $producto['stock']];
            }
            
            // Verificar si el producto ya está en el carrito
            $query = "SELECT id, cantidad FROM carrito WHERE usuario_id = ? AND producto_id = ?";
            $stmt = $this->conexion->prepare($query);
            $stmt->bind_param("ii", $usuario_id, $producto_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($resultado->num_rows > 0) {
                // El producto ya está en el carrito, actualizar cantidad
                $item = $resultado->fetch_assoc();
                $nueva_cantidad = $item['cantidad'] + $cantidad;
                
                // Verificar si la nueva cantidad excede el stock
                if ($nueva_cantidad > $producto['stock']) {
                    return ["error" => "No hay suficiente stock disponible. Stock actual: " . $producto['stock']];
                }
                
                $query = "UPDATE carrito SET cantidad = ? WHERE id = ?";
                $stmt = $this->conexion->prepare($query);
                $stmt->bind_param("ii", $nueva_cantidad, $item['id']);
                $stmt->execute();
                
                if ($stmt->affected_rows > 0) {
                    return ["success" => "Producto actualizado en el carrito.", "cantidad" => $nueva_cantidad];
                } else {
                    return ["error" => "Error al actualizar el producto en el carrito."];
                }
            } else {
                // El producto no está en el carrito, agregarlo
                $query = "INSERT INTO carrito (usuario_id, producto_id, cantidad, fecha_agregado) VALUES (?, ?, ?, NOW())";
                $stmt = $this->conexion->prepare($query);
                $stmt->bind_param("iii", $usuario_id, $producto_id, $cantidad);
                $stmt->execute();
                
                if ($stmt->affected_rows > 0) {
                    return ["success" => "Producto agregado al carrito.", "carrito_id" => $stmt->insert_id];
                } else {
                    return ["error" => "Error al agregar el producto al carrito."];
                }
            }
            
        } catch (Exception $e) {
            return ["error" => "Error al agregar el producto: " . $e->getMessage()];
        }
    }
    
    // Actualizar cantidad de producto en el carrito
    public function actualizarCantidad($usuario_id, $carrito_id, $cantidad) {
        try {
            // Verificar si el item pertenece al usuario
            $query = "SELECT c.id, c.producto_id, p.stock 
                     FROM carrito c 
                     INNER JOIN productos p ON c.producto_id = p.id 
                     WHERE c.id = ? AND c.usuario_id = ?";
            $stmt = $this->conexion->prepare($query);
            $stmt->bind_param("ii", $carrito_id, $usuario_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($resultado->num_rows === 0) {
                return ["error" => "Item de carrito no encontrado."];
            }
            
            $item = $resultado->fetch_assoc();
            
            // Verificar si hay suficiente stock
            if ($cantidad > $item['stock']) {
                return ["error" => "No hay suficiente stock disponible. Stock actual: " . $item['stock']];
            }
            
            // Actualizar cantidad
            $query = "UPDATE carrito SET cantidad = ? WHERE id = ? AND usuario_id = ?";
            $stmt = $this->conexion->prepare($query);
            $stmt->bind_param("iii", $cantidad, $carrito_id, $usuario_id);
            $stmt->execute();
            
            if ($stmt->affected_rows > 0) {
                return ["success" => "Cantidad actualizada."];
            } else {
                return ["error" => "Error al actualizar la cantidad."];
            }
            
        } catch (Exception $e) {
            return ["error" => "Error al actualizar la cantidad: " . $e->getMessage()];
        }
    }
    
    // Eliminar producto del carrito
    public function eliminarProducto($usuario_id, $carrito_id) {
        try {
            // Verificar si el item pertenece al usuario
            $query = "SELECT id FROM carrito WHERE id = ? AND usuario_id = ?";
            $stmt = $this->conexion->prepare($query);
            $stmt->bind_param("ii", $carrito_id, $usuario_id);
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($resultado->num_rows === 0) {
                return ["error" => "Item de carrito no encontrado."];
            }
            
            // Eliminar item
            $query = "DELETE FROM carrito WHERE id = ? AND usuario_id = ?";
            $stmt = $this->conexion->prepare($query);
            $stmt->bind_param("ii", $carrito_id, $usuario_id);
            $stmt->execute();
            
            if ($stmt->affected_rows > 0) {
                return ["success" => "Producto eliminado del carrito."];
            } else {
                return ["error" => "Error al eliminar el producto del carrito."];
            }
            
        } catch (Exception $e) {
            return ["error" => "Error al eliminar el producto: " . $e->getMessage()];
        }
    }
    
    // Vaciar carrito
    public function vaciarCarrito($usuario_id) {
        try {
            $query = "DELETE FROM carrito WHERE usuario_id = ?";
            $stmt = $this->conexion->prepare($query);
            $stmt->bind_param("i", $usuario_id);
            $stmt->execute();
            
            return ["success" => "Carrito vaciado exitosamente."];
            
        } catch (Exception $e) {
            return ["error" => "Error al vaciar el carrito: " . $e->getMessage()];
        }
    }
}
?>