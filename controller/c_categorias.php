<?php
session_start();
include_once("../model/m_categorias.php");

class ControladorCategorias {
    private $modelo;
    
    public function __construct() {
        global $conexion;
        $this->modelo = new Categorias($conexion);
    }
    
    // Verificar si el usuario está autenticado
    private function estaAutenticado() {
        return isset($_SESSION['usuario_id']);
    }
    
    // Verificar si el usuario es administrador
    private function esAdmin() {
        return isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'admin';
    }
    
    // Obtener todas las categorías
    public function obtenerTodas() {
        return $this->modelo->obtenerTodas();
    }
    
    // Obtener categorías activas
    public function obtenerActivas() {
        return $this->modelo->obtenerActivas();
    }
    
    // Obtener una categoría por ID
    public function obtenerPorId() {
        $id = isset($_GET["id"]) ? $_GET["id"] : "";
        
        if (empty($id)) {
            return ["error" => "ID de categoría no proporcionado."];
        }
        
        $categoria = $this->modelo->obtenerPorId($id);
        
        if ($categoria) {
            return $categoria;
        } else {
            return ["error" => "Categoría no encontrada."];
        }
    }
    
    // Crear una nueva categoría (solo admin)
    public function crear() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!$this->estaAutenticado() || !$this->esAdmin()) {
                return ["error" => "No tiene permisos para realizar esta acción."];
            }
            
            $nombre = isset($_POST["nombre"]) ? $_POST["nombre"] : "";
            $descripcion = isset($_POST["descripcion"]) ? $_POST["descripcion"] : null;
            
            // Validar que el nombre no esté vacío
            if (empty($nombre)) {
                return ["error" => "El nombre de la categoría es obligatorio."];
            }
            
            // Crear categoría
            $resultado = $this->modelo->crear($nombre, $descripcion);
            
            return $resultado;
        }
        
        return ["error" => "Método no permitido."];
    }
    
    // Actualizar una categoría existente (solo admin)
    public function actualizar() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!$this->estaAutenticado() || !$this->esAdmin()) {
                return ["error" => "No tiene permisos para realizar esta acción."];
            }
            
            $id = isset($_POST["id"]) ? $_POST["id"] : "";
            $nombre = isset($_POST["nombre"]) ? $_POST["nombre"] : "";
            $descripcion = isset($_POST["descripcion"]) ? $_POST["descripcion"] : null;
            $activo = isset($_POST["activo"]) ? (bool)$_POST["activo"] : true;
            
            // Validar que el ID y el nombre no estén vacíos
            if (empty($id) || empty($nombre)) {
                return ["error" => "El ID y el nombre de la categoría son obligatorios."];
            }
            
            // Actualizar categoría
            $resultado = $this->modelo->actualizar($id, $nombre, $descripcion, $activo);
            
            return $resultado;
        }
        
        return ["error" => "Método no permitido."];
    }
    
    // Eliminar una categoría (solo admin)
    public function eliminar() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!$this->estaAutenticado() || !$this->esAdmin()) {
                return ["error" => "No tiene permisos para realizar esta acción."];
            }
            
            $id = isset($_POST["id"]) ? $_POST["id"] : "";
            
            // Validar que el ID no esté vacío
            if (empty($id)) {
                return ["error" => "El ID de la categoría es obligatorio."];
            }
            
            // Eliminar categoría
            $resultado = $this->modelo->eliminar($id);
            
            return $resultado;
        }
        
        return ["error" => "Método no permitido."];
    }
    
    // Cambiar estado de una categoría (activar/desactivar) (solo admin)
    public function cambiarEstado() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (!$this->estaAutenticado() || !$this->esAdmin()) {
                return ["error" => "No tiene permisos para realizar esta acción."];
            }
            
            $id = isset($_POST["id"]) ? $_POST["id"] : "";
            $activo = isset($_POST["activo"]) ? (bool)$_POST["activo"] : true;
            
            // Validar que el ID no esté vacío
            if (empty($id)) {
                return ["error" => "El ID de la categoría es obligatorio."];
            }
            
            // Cambiar estado
            $resultado = $this->modelo->cambiarEstado($id, $activo);
            
            return $resultado;
        }
        
        return ["error" => "Método no permitido."];
    }
}

// Crear instancia del controlador
$controladorCategorias = new ControladorCategorias();

// Procesar la acción solicitada
$accion = isset($_GET["action"]) ? $_GET["action"] : "";

switch ($accion) {
    case "obtener_todas":
        $categorias = $controladorCategorias->obtenerTodas();
        echo json_encode($categorias);
        break;
        
    case "obtener_activas":
        $categorias = $controladorCategorias->obtenerActivas();
        echo json_encode($categorias);
        break;
        
    case "obtener_por_id":
        $categoria = $controladorCategorias->obtenerPorId();
        echo json_encode($categoria);
        break;
        
    case "crear":
        $resultado = $controladorCategorias->crear();
        echo json_encode($resultado);
        break;
        
    case "actualizar":
        $resultado = $controladorCategorias->actualizar();
        echo json_encode($resultado);
        break;
        
    case "eliminar":
        $resultado = $controladorCategorias->eliminar();
        echo json_encode($resultado);
        break;
        
    case "cambiar_estado":
        $resultado = $controladorCategorias->cambiarEstado();
        echo json_encode($resultado);
        break;
        
    default:
        echo json_encode(["error" => "Acción no válida."]);
        break;
}
?>