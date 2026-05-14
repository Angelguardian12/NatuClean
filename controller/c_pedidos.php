<?php
session_start();
include_once("../model/m_pedidos.php");

class ControladorPedidos {
    private $modelo;
    
    public function __construct() {
        global $conexion;
        $this->modelo = new Pedidos($conexion);
    }
    
    // Verificar si el usuario está autenticado
    private function estaAutenticado() {
        return isset($_SESSION['usuario_id']);
    }
    
    // Verificar si el usuario es administrador
    private function esAdmin() {
        return isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'admin';
    }
    
    // Obtener todos los pedidos (solo admin)
    public function obtenerTodos() {
        if (!$this->estaAutenticado() || !$this->esAdmin()) {
            return ["error" => "No tiene permisos para realizar esta acción."];
        }
        
        return $this->modelo->obtenerTodos();
    }
    
    // Obtener pedidos por estado (solo admin)
    public function obtenerPorEstado() {
        if (!$this->estaAutenticado() || !$this->esAdmin()) {
            return ["error" => "No tiene permisos para realizar esta acción."];
        }
        
        $estado = isset($_GET["estado"]) ? $_GET["estado"] : "";
        
        if (empty($estado)) {
            return ["error" => "Estado no proporcionado."];
        }
        
        return $this->modelo->obtenerPorEstado($estado);
    }
    
    // Obtener pedidos de un usuario
    public function obtenerPorUsuario() {
        if (!$this->estaAutenticado()) {
            return ["error" => "Debe iniciar sesión para realizar esta acción."];
        }
        
        $usuario_id = isset($_GET["usuario_id"]) ? $_GET["usuario_id"] : $_SESSION['usuario_id'];
        
        // Si no es admin, solo puede ver sus propios pedidos
        if (!$this->esAdmin() && $usuario_id != $_SESSION['usuario_id']) {
            return ["error" => "No tiene permisos para ver pedidos de otros usuarios."];
        }
        
        return $this->modelo->obtenerPorUsuario($usuario_id);
    }
    
    // Obtener un pedido por ID
    public function obtenerPorId() {
        if (!$this->estaAutenticado()) {
            return ["error" => "Debe iniciar sesión para realizar esta acción."];
        }
        
        $id = isset($_GET["id"]) ? $_GET["id"] : "";
        
        if (empty($id)) {
            return ["error" => "ID de pedido no proporcionado."];
        }
        
        $pedido = $this->modelo->obtenerPorId($id);
        
        if (!$pedido) {
            return ["error" => "Pedido no encontrado."];
        }
        
        // Si no es admin, solo puede ver sus propios pedidos
        if (!$this->esAdmin() && $pedido['usuario_id'] != $_SESSION['usuario_id']) {
            return ["error" => "No tiene permisos para ver este pedido."];
        }
        
        return $pedido;
    }
    
    // Crear un nuevo pedido
    public function crear() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!$this->estaAutenticado()) {
                return ["error" => "Debe iniciar sesión para realizar esta acción."];
            }
            
            $usuario_id = $_SESSION['usuario_id'];
            $direccion_envio = isset($_POST["direccion_envio"]) ? $_POST["direccion_envio"] : "";
            $telefono_contacto = isset($_POST["telefono_contacto"]) ? $_POST["telefono_contacto"] : "";
            $notas = isset($_POST["notas"]) ? $_POST["notas"] : "";
            $items = isset($_POST["items"]) ? json_decode($_POST["items"], true) : [];
            
            // Validar campos obligatorios
            if (empty($direccion_envio) || empty($telefono_contacto)) {
                return ["error" => "La dirección de envío y el teléfono de contacto son obligatorios."];
            }
            
            // Validar que haya al menos un producto en el pedido
            if (empty($items)) {
                return ["error" => "El pedido debe contener al menos un producto."];
            }
            
            // Validar formato de los items
            foreach ($items as $item) {
                if (!isset($item['producto_id']) || !isset($item['cantidad']) || $item['cantidad'] <= 0) {
                    return ["error" => "Formato de productos inválido."];
                }
            }
            
            // Crear pedido
            $resultado = $this->modelo->crear($usuario_id, $direccion_envio, $telefono_contacto, $notas, $items);
            
            return $resultado;
        }
        
        return ["error" => "Método no permitido."];
    }
    
    // Actualizar estado de un pedido (solo admin)
    public function actualizarEstado() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!$this->estaAutenticado() || !$this->esAdmin()) {
                return ["error" => "No tiene permisos para realizar esta acción."];
            }
            
            $id = isset($_POST["id"]) ? $_POST["id"] : "";
            $estado = isset($_POST["estado"]) ? $_POST["estado"] : "";
            
            // Validar campos obligatorios
            if (empty($id) || empty($estado)) {
                return ["error" => "El ID del pedido y el estado son obligatorios."];
            }
            
            // Actualizar estado
            $resultado = $this->modelo->actualizarEstado($id, $estado);
            
            return $resultado;
        }
        
        return ["error" => "Método no permitido."];
    }
    
    // Cancelar un pedido
    public function cancelar() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!$this->estaAutenticado()) {
                return ["error" => "Debe iniciar sesión para realizar esta acción."];
            }
            
            $id = isset($_POST["id"]) ? $_POST["id"] : "";
            
            // Validar que el ID no esté vacío
            if (empty($id)) {
                return ["error" => "El ID del pedido es obligatorio."];
            }
            
            // Verificar si el usuario tiene permisos para cancelar el pedido
            $pedido = $this->modelo->obtenerPorId($id);
            
            if (!$pedido) {
                return ["error" => "Pedido no encontrado."];
            }
            
            // Si no es admin, solo puede cancelar sus propios pedidos
            if (!$this->esAdmin() && $pedido['usuario_id'] != $_SESSION['usuario_id']) {
                return ["error" => "No tiene permisos para cancelar este pedido."];
            }
            
            // Cancelar pedido
            $resultado = $this->modelo->cancelar($id);
            
            return $resultado;
        }
        
        return ["error" => "Método no permitido."];
    }
    
    // Generar reporte de ventas por período (solo admin)
    public function reporteVentas() {
        if (!$this->estaAutenticado() || !$this->esAdmin()) {
            return ["error" => "No tiene permisos para realizar esta acción."];
        }
        
        $fecha_inicio = isset($_GET["fecha_inicio"]) ? $_GET["fecha_inicio"] : date('Y-m-01'); // Primer día del mes actual
        $fecha_fin = isset($_GET["fecha_fin"]) ? $_GET["fecha_fin"] : date('Y-m-d'); // Día actual
        
        return $this->modelo->reporteVentas($fecha_inicio, $fecha_fin);
    }
    
    // Obtener estadísticas de ventas (solo admin)
    public function obtenerEstadisticas() {
        if (!$this->estaAutenticado() || !$this->esAdmin()) {
            return ["error" => "No tiene permisos para realizar esta acción."];
        }
        
        return $this->modelo->obtenerEstadisticas();
    }
}

// Crear instancia del controlador
$controladorPedidos = new ControladorPedidos();

// Procesar la acción solicitada
$accion = isset($_GET["action"]) ? $_GET["action"] : "";

switch ($accion) {
    case "obtener_todos":
        $pedidos = $controladorPedidos->obtenerTodos();
        echo json_encode($pedidos);
        break;
        
    case "obtener_por_estado":
        $pedidos = $controladorPedidos->obtenerPorEstado();
        echo json_encode($pedidos);
        break;
        
    case "obtener_por_usuario":
        $pedidos = $controladorPedidos->obtenerPorUsuario();
        echo json_encode($pedidos);
        break;
        
    case "obtener_por_id":
        $pedido = $controladorPedidos->obtenerPorId();
        echo json_encode($pedido);
        break;
        
    case "crear":
        $resultado = $controladorPedidos->crear();
        echo json_encode($resultado);
        break;
        
    case "actualizar_estado":
        $resultado = $controladorPedidos->actualizarEstado();
        echo json_encode($resultado);
        break;
        
    case "cancelar":
        $resultado = $controladorPedidos->cancelar();
        echo json_encode($resultado);
        break;
        
    case "reporte_ventas":
        $ventas = $controladorPedidos->reporteVentas();
        echo json_encode($ventas);
        break;
        
    case "estadisticas":
        $estadisticas = $controladorPedidos->obtenerEstadisticas();
        echo json_encode($estadisticas);
        break;
        
    default:
        echo json_encode(["error" => "Acción no válida."]);
        break;
}
?>