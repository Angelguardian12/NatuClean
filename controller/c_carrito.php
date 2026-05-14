<?php
session_start();
include_once("../model/m_carrito.php");

class ControladorCarrito {
    private $modelo;
    
    public function __construct() {
        global $conexion;
        $this->modelo = new Carrito($conexion);
    }
    
    //Verificar si el usuario esta autenticado
    private function estaAutenticado() {
        return isset($_SESSION['usuario_id']);
    }
    
    //Obtener carrito del usuario actual
    public function obtenerCarrito() {
        if (!$this->estaAutenticado()) {
            return ["error" => "Debe iniciar sesión para ver el carrito."];
        }
        
        $usuario_id = $_SESSION['usuario_id'];
        return $this->modelo->obtenerCarrito($usuario_id);
    }
    
    //Agregar producto al carrito
    public function agregarProducto() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!$this->estaAutenticado()) {
                return ["error" => "Debe iniciar sesión para agregar productos al carrito."];
            }
            
            $usuario_id = $_SESSION['usuario_id'];
            $producto_id = isset($_POST["producto_id"]) ? $_POST["producto_id"] : "";
            $cantidad = isset($_POST["cantidad"]) ? intval($_POST["cantidad"]) : 1;
            
            //Validar que los campos no esten vacios
            if (empty($producto_id)) {
                return ["error" => "Producto no válido."];
            }
            
            //Validar que la cantidad sea mayor a 0
            if ($cantidad <= 0) {
                return ["error" => "La cantidad debe ser mayor a 0."];
            }
            
            //Agregar producto al carrito
            $resultado = $this->modelo->agregarProducto($usuario_id, $producto_id, $cantidad);
            
            return $resultado;
        }
        
        return ["error" => "Método no permitido."];
    }
    
    //Actualizar cantidad de producto en el carrito
    public function actualizarCantidad() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!$this->estaAutenticado()) {
                return ["error" => "Debe iniciar sesión para actualizar el carrito."];
            }
            
            $usuario_id = $_SESSION['usuario_id'];
            $carrito_id = isset($_POST["carrito_id"]) ? $_POST["carrito_id"] : "";
            $cantidad = isset($_POST["cantidad"]) ? intval($_POST["cantidad"]) : 0;
            
            //Validar que los campos no estén vacíos
            if (empty($carrito_id)) {
                return ["error" => "Item de carrito no válido."];
            }
            
            //Validar que la cantidad sea mayor a 0
            if ($cantidad <= 0) {
                return ["error" => "La cantidad debe ser mayor a 0."];
            }
            
            //Actualizar cantidad
            $resultado = $this->modelo->actualizarCantidad($usuario_id, $carrito_id, $cantidad);
            
            return $resultado;
        }
        
        return ["error" => "Método no permitido."];
    }
    
    //Eliminar producto del carrito
    public function eliminarProducto() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!$this->estaAutenticado()) {
                return ["error" => "Debe iniciar sesión para eliminar productos del carrito."];
            }
            
            $usuario_id = $_SESSION['usuario_id'];
            $carrito_id = isset($_POST["carrito_id"]) ? $_POST["carrito_id"] : "";
            
            //Validar que los campos no estén vacíos
            if (empty($carrito_id)) {
                return ["error" => "Item de carrito no válido."];
            }
            
            //Eliminar producto
            $resultado = $this->modelo->eliminarProducto($usuario_id, $carrito_id);
            
            return $resultado;
        }
        
        return ["error" => "Método no permitido."];
    }
    
    // Vaciar carrito
    public function vaciarCarrito() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!$this->estaAutenticado()) {
                return ["error" => "Debe iniciar sesión para vaciar el carrito."];
            }
            $usuario_id = $_SESSION['usuario_id'];
            // Vaciar carrito
            $resultado = $this->modelo->vaciarCarrito($usuario_id);
            return $resultado;
        }
        return ["error" => "Método no permitido."];
    }
}

// Crear instancia del controlador
$controladorCarrito = new ControladorCarrito();

// Procesar la acción solicitada
$accion = isset($_GET["action"]) ? $_GET["action"] : "";

switch ($accion) {
    case "obtener_carrito":
        $carrito = $controladorCarrito->obtenerCarrito();
        echo json_encode($carrito);
        break;
        
    case "agregar_producto":
        $resultado = $controladorCarrito->agregarProducto();
        echo json_encode($resultado);
        break;
        
    case "actualizar_cantidad":
        $resultado = $controladorCarrito->actualizarCantidad();
        echo json_encode($resultado);
        break;
        
    case "eliminar_producto":
        $resultado = $controladorCarrito->eliminarProducto();
        echo json_encode($resultado);
        break;
        
    case "vaciar_carrito":
        $resultado = $controladorCarrito->vaciarCarrito();
        echo json_encode($resultado);
        break;
        
    default:
        echo json_encode(["error" => "Acción no válida."]);
        break;
}
?>