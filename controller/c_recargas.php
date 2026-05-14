<?php
require_once '../model/m_recargas.php';
require_once '../model/m_productos.php';

class ControladorRecargas {
    private $modeloRecargas;
    private $modeloProductos;
    
    public function __construct() {
        $this->modeloRecargas = new Recargas();
        $this->modeloProductos = new Productos();
    }
    
    public function crearRecarga($usuario_id, $producto_id, $cantidad_ml, $notas = '') {
        try {
            // Verificar que el producto sea recargable
            $producto = $this->modeloProductos->obtenerPorId($producto_id);
            if (!$producto || !$producto['es_recargable']) {
                return ['success' => false, 'message' => 'El producto no es recargable'];
            }
            
            // Calcular precio total
            $precio_total = $cantidad_ml * $producto['precio_recarga'];
            
            $resultado = $this->modeloRecargas->crear($usuario_id, $producto_id, $cantidad_ml, $precio_total, $notas);
            
            if ($resultado) {
                return ['success' => true, 'message' => 'Recarga solicitada exitosamente', 'id' => $resultado];
            } else {
                return ['success' => false, 'message' => 'Error al crear la recarga'];
            }
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }
    
    public function obtenerTodas() {
        try {
            return $this->modeloRecargas->obtenerTodas();
        } catch (Exception $e) {
            return [];
        }
    }
    
    public function obtenerPorUsuario($usuario_id) {
        try {
            return $this->modeloRecargas->obtenerPorUsuario($usuario_id);
        } catch (Exception $e) {
            return [];
        }
    }
    
    public function cambiarEstado($id, $estado) {
        try {
            $resultado = $this->modeloRecargas->cambiarEstado($id, $estado);
            if ($resultado) {
                return ['success' => true, 'message' => 'Estado actualizado correctamente'];
            } else {
                return ['success' => false, 'message' => 'Error al actualizar el estado'];
            }
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }
    
    public function obtenerProductosRecargables() {
        try {
            return $this->modeloProductos->obtenerRecargables();
        } catch (Exception $e) {
            return [];
        }
    }
}

// Manejo de peticiones AJAX
$controlador = new ControladorRecargas();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'crear':
            session_start();
            if (!isset($_SESSION['usuario_id'])) {
                echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
                break;
            }
            
            $usuario_id = $_SESSION['usuario_id'];
            $producto_id = $_POST['producto_id'] ?? 0;
            $cantidad_ml = $_POST['cantidad_ml'] ?? 0;
            $notas = $_POST['notas'] ?? '';
            
            $resultado = $controlador->crearRecarga($usuario_id, $producto_id, $cantidad_ml, $notas);
            echo json_encode($resultado);
            break;
            
        case 'obtener_todas':
            session_start();
            if (!isset($_SESSION['usuario_id']) || $_SESSION['tipo_usuario'] !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
                break;
            }
            
            $recargas = $controlador->obtenerTodas();
            echo json_encode(['success' => true, 'data' => $recargas]);
            break;
            
        case 'obtener_por_usuario':
            session_start();
            if (!isset($_SESSION['usuario_id'])) {
                echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
                break;
            }
            
            $usuario_id = $_SESSION['usuario_id'];
            $recargas = $controlador->obtenerPorUsuario($usuario_id);
            echo json_encode(['success' => true, 'data' => $recargas]);
            break;
            
        case 'cambiar_estado':
            session_start();
            if (!isset($_SESSION['usuario_id']) || $_SESSION['tipo_usuario'] !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
                break;
            }
            
            $id = $_POST['id'] ?? 0;
            $estado = $_POST['estado'] ?? '';
            
            $resultado = $controlador->cambiarEstado($id, $estado);
            echo json_encode($resultado);
            break;
            
        case 'obtener_productos_recargables':
            $productos = $controlador->obtenerProductosRecargables();
            echo json_encode(['success' => true, 'data' => $productos]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            break;
    }
} else if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    
    switch ($action) {
        case 'create':
        case 'crear':
            echo json_encode(['success' => false, 'message' => 'Método no permitido para crear recarga']);
            break;
            
        case 'obtener_todas':
            session_start();
            if (!isset($_SESSION['usuario_id']) || $_SESSION['tipo_usuario'] !== 'admin') {
                echo json_encode(['success' => false, 'message' => 'Acceso denegado']);
                break;
            }
            
            $recargas = $controlador->obtenerTodas();
            echo json_encode(['success' => true, 'data' => $recargas]);
            break;
            
        case 'obtener_por_usuario':
            session_start();
            if (!isset($_SESSION['usuario_id'])) {
                echo json_encode(['success' => false, 'message' => 'Usuario no autenticado']);
                break;
            }
            
            $usuario_id = $_SESSION['usuario_id'];
            $recargas = $controlador->obtenerPorUsuario($usuario_id);
            echo json_encode(['success' => true, 'data' => $recargas]);
            break;
            
        case 'obtener_productos_recargables':
            $productos = $controlador->obtenerProductosRecargables();
            echo json_encode(['success' => true, 'data' => $productos]);
            break;
            
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            break;
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
}
?>