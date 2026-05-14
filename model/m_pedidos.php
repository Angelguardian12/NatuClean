<?php
include_once("../config/c_conexion.php");

class Pedidos {
    private $conexion;
    
    public function __construct($conexion) {
        $this->conexion = $conexion;
    }
    
    // Obtener todos los pedidos
    public function obtenerTodos() {
        $sql = "SELECT p.*, u.nombre, u.apellido 
                FROM tbl_pedidos p 
                JOIN tbl_usuarios u ON p.usuario_id = u.id 
                ORDER BY p.fecha_pedido DESC";
        $resultado = mysqli_query($this->conexion, $sql);
        $pedidos = [];
        
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $pedidos[] = $fila;
        }
        
        return $pedidos;
    }
    
    // Obtener pedidos por estado
    public function obtenerPorEstado($estado) {
        $sql = "SELECT p.*, u.nombre, u.apellido 
                FROM tbl_pedidos p 
                JOIN tbl_usuarios u ON p.usuario_id = u.id 
                WHERE p.estado = ? 
                ORDER BY p.fecha_pedido DESC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("s", $estado);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $pedidos = [];
        
        while ($fila = $resultado->fetch_assoc()) {
            $pedidos[] = $fila;
        }
        
        return $pedidos;
    }
    
    // Obtener pedidos de un usuario
    public function obtenerPorUsuario($usuario_id) {
        $sql = "SELECT * FROM tbl_pedidos WHERE usuario_id = ? ORDER BY fecha_pedido DESC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("i", $usuario_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $pedidos = [];
        
        while ($fila = $resultado->fetch_assoc()) {
            $pedidos[] = $fila;
        }
        
        return $pedidos;
    }
    
    // Obtener un pedido por ID
    public function obtenerPorId($id) {
        $sql = "SELECT p.*, u.nombre, u.apellido, u.email, u.telefono 
                FROM tbl_pedidos p 
                JOIN tbl_usuarios u ON p.usuario_id = u.id 
                WHERE p.id = ?";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows > 0) {
            $pedido = $resultado->fetch_assoc();
            $pedido['detalles'] = $this->obtenerDetallesPedido($id);
            return $pedido;
        }
        
        return null;
    }
    
    // Obtener detalles de un pedido
    public function obtenerDetallesPedido($pedido_id) {
        $sql = "SELECT d.*, p.nombre as producto_nombre, p.imagen 
                FROM tbl_detalles_pedido d 
                JOIN tbl_productos p ON d.producto_id = p.id 
                WHERE d.pedido_id = ?";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("i", $pedido_id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $detalles = [];
        
        while ($fila = $resultado->fetch_assoc()) {
            $detalles[] = $fila;
        }
        
        return $detalles;
    }
    
    // Crear un nuevo pedido
    public function crear($usuario_id, $direccion_envio, $telefono_contacto, $notas, $items) {
        // Iniciar transacción
        $this->conexion->begin_transaction();
        
        try {
            // Calcular total del pedido
            $total = 0;
            foreach ($items as $item) {
                // Obtener precio actual del producto
                $stmt = $this->conexion->prepare("SELECT precio, stock FROM tbl_productos WHERE id = ? AND activo = 1");
                $stmt->bind_param("i", $item['producto_id']);
                $stmt->execute();
                $resultado = $stmt->get_result();
                
                if ($resultado->num_rows === 0) {
                    throw new Exception("Producto no encontrado o no disponible.");
                }
                
                $producto = $resultado->fetch_assoc();
                
                // Verificar stock disponible
                if ($producto['stock'] < $item['cantidad']) {
                    throw new Exception("Stock insuficiente para el producto ID: " . $item['producto_id']);
                }
                
                // Calcular subtotal
                $subtotal = $producto['precio'] * $item['cantidad'];
                $total += $subtotal;
                
                // Actualizar stock
                $nuevo_stock = $producto['stock'] - $item['cantidad'];
                $stmt = $this->conexion->prepare("UPDATE tbl_productos SET stock = ? WHERE id = ?");
                $stmt->bind_param("ii", $nuevo_stock, $item['producto_id']);
                $stmt->execute();
            }
            
            // Crear pedido
            $stmt = $this->conexion->prepare("INSERT INTO tbl_pedidos (usuario_id, total, direccion_envio, telefono_contacto, notas) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("idsss", $usuario_id, $total, $direccion_envio, $telefono_contacto, $notas);
            $stmt->execute();
            $pedido_id = $stmt->insert_id;
            
            // Crear detalles del pedido
            foreach ($items as $item) {
                $stmt = $this->conexion->prepare("SELECT precio FROM tbl_productos WHERE id = ?");
                $stmt->bind_param("i", $item['producto_id']);
                $stmt->execute();
                $resultado = $stmt->get_result();
                $producto = $resultado->fetch_assoc();
                
                $precio_unitario = $producto['precio'];
                $subtotal = $precio_unitario * $item['cantidad'];
                
                $stmt = $this->conexion->prepare("INSERT INTO tbl_detalles_pedido (pedido_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("iiids", $pedido_id, $item['producto_id'], $item['cantidad'], $precio_unitario, $subtotal);
                $stmt->execute();
            }
            
            // Confirmar transacción
            $this->conexion->commit();
            
            return ["success" => "Pedido creado exitosamente.", "id" => $pedido_id];
        } catch (Exception $e) {
            // Revertir transacción en caso de error
            $this->conexion->rollback();
            return ["error" => "Error al crear el pedido: " . $e->getMessage()];
        }
    }
    
    // Actualizar estado de un pedido
    public function actualizarEstado($id, $estado) {
        $estados_validos = ['pendiente', 'procesando', 'enviado', 'entregado', 'cancelado'];
        
        if (!in_array($estado, $estados_validos)) {
            return ["error" => "Estado no válido."];
        }
        
        $stmt = $this->conexion->prepare("UPDATE tbl_pedidos SET estado = ? WHERE id = ?");
        $stmt->bind_param("si", $estado, $id);
        
        if ($stmt->execute()) {
            return ["success" => "Estado del pedido actualizado exitosamente."];
        } else {
            return ["error" => "Error al actualizar el estado del pedido: " . $this->conexion->error];
        }
    }
    
    // Cancelar un pedido
    public function cancelar($id) {
        // Verificar si el pedido existe y no está ya cancelado o entregado
        $stmt = $this->conexion->prepare("SELECT estado FROM tbl_pedidos WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows === 0) {
            return ["error" => "Pedido no encontrado."];
        }
        
        $pedido = $resultado->fetch_assoc();
        
        if ($pedido['estado'] === 'cancelado') {
            return ["error" => "El pedido ya está cancelado."];
        }
        
        if ($pedido['estado'] === 'entregado') {
            return ["error" => "No se puede cancelar un pedido ya entregado."];
        }
        
        // Iniciar transacción
        $this->conexion->begin_transaction();
        
        try {
            // Obtener detalles del pedido para restaurar stock
            $detalles = $this->obtenerDetallesPedido($id);
            
            foreach ($detalles as $detalle) {
                // Restaurar stock
                $stmt = $this->conexion->prepare("UPDATE tbl_productos SET stock = stock + ? WHERE id = ?");
                $stmt->bind_param("ii", $detalle['cantidad'], $detalle['producto_id']);
                $stmt->execute();
            }
            
            // Actualizar estado del pedido a cancelado
            $estado = 'cancelado';
            $stmt = $this->conexion->prepare("UPDATE tbl_pedidos SET estado = ? WHERE id = ?");
            $stmt->bind_param("si", $estado, $id);
            $stmt->execute();
            
            // Confirmar transacción
            $this->conexion->commit();
            
            return ["success" => "Pedido cancelado exitosamente."];
        } catch (Exception $e) {
            // Revertir transacción en caso de error
            $this->conexion->rollback();
            return ["error" => "Error al cancelar el pedido: " . $e->getMessage()];
        }
    }
    
    // Generar reporte de ventas por período
    public function reporteVentas($fecha_inicio, $fecha_fin) {
        $sql = "SELECT p.id, p.fecha_pedido, p.estado, p.total, 
                       u.nombre, u.apellido, COUNT(d.id) as num_productos 
                FROM tbl_pedidos p 
                JOIN tbl_usuarios u ON p.usuario_id = u.id 
                JOIN tbl_detalles_pedido d ON p.id = d.pedido_id 
                WHERE p.fecha_pedido BETWEEN ? AND ? 
                AND p.estado != 'cancelado' 
                GROUP BY p.id 
                ORDER BY p.fecha_pedido DESC";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("ss", $fecha_inicio, $fecha_fin);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $ventas = [];
        
        while ($fila = $resultado->fetch_assoc()) {
            $ventas[] = $fila;
        }
        
        return $ventas;
    }
    
    // Obtener estadísticas de ventas
    public function obtenerEstadisticas() {
        // Total de ventas del día
        $hoy = date('Y-m-d');
        $sql = "SELECT COUNT(*) as total_pedidos, SUM(total) as total_ventas 
                FROM tbl_pedidos 
                WHERE DATE(fecha_pedido) = ? 
                AND estado != 'cancelado'";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("s", $hoy);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $ventas_hoy = $resultado->fetch_assoc();
        
        // Total de ventas del mes
        $mes_actual = date('Y-m');
        $sql = "SELECT COUNT(*) as total_pedidos, SUM(total) as total_ventas 
                FROM tbl_pedidos 
                WHERE DATE_FORMAT(fecha_pedido, '%Y-%m') = ? 
                AND estado != 'cancelado'";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("s", $mes_actual);
        $stmt->execute();
        $resultado = $stmt->get_result();
        $ventas_mes = $resultado->fetch_assoc();
        
        // Productos más vendidos
        $sql = "SELECT p.id, p.nombre, SUM(d.cantidad) as total_vendido 
                FROM tbl_productos p 
                JOIN tbl_detalles_pedido d ON p.id = d.producto_id 
                JOIN tbl_pedidos pe ON d.pedido_id = pe.id 
                WHERE pe.estado != 'cancelado' 
                GROUP BY p.id 
                ORDER BY total_vendido DESC 
                LIMIT 5";
        $resultado = mysqli_query($this->conexion, $sql);
        $productos_top = [];
        
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $productos_top[] = $fila;
        }
        
        return [
            'ventas_hoy' => $ventas_hoy,
            'ventas_mes' => $ventas_mes,
            'productos_top' => $productos_top
        ];
    }
}
?>