<?php
include("../config/c_conexion.php");

class Usuarios {
    private $conexion;
    
    public function __construct($conexion) {
        $this->conexion = $conexion;
    }
    
    // Obtener todos los usuarios
    public function obtenerTodos() {
        $sql = "SELECT id, nombre, apellido, email, username, telefono, tipo_usuario, fecha_registro, activo FROM tbl_usuarios";
        $resultado = mysqli_query($this->conexion, $sql);
        $usuarios = [];
        
        while ($fila = mysqli_fetch_assoc($resultado)) {
            $usuarios[] = $fila;
        }
        
        return $usuarios;
    }
    
    // Obtener un usuario por ID
    public function obtenerPorId($id) {
        $sql = "SELECT id, nombre, apellido, email, username, telefono, tipo_usuario, fecha_registro, activo FROM tbl_usuarios WHERE id = ?";
        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows > 0) {
            return $resultado->fetch_assoc();
        }
        
        return null;
    }
    
    // Crear un nuevo usuario
    public function crear($nombre, $apellido, $email, $username, $password, $telefono = null, $tipo_usuario = 'cliente') {
        // Verificar si el usuario o email ya existen
        $stmt = $this->conexion->prepare("SELECT id FROM tbl_usuarios WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            return ["error" => "El nombre de usuario o el correo electrónico ya están registrados."];
        }
        
        // Hashear la contraseña
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Insertar nuevo usuario
        $stmt = $this->conexion->prepare("INSERT INTO tbl_usuarios (nombre, apellido, email, username, password, telefono, tipo_usuario) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $nombre, $apellido, $email, $username, $hashed_password, $telefono, $tipo_usuario);
        
        if ($stmt->execute()) {
            return ["success" => "Usuario creado exitosamente.", "id" => $stmt->insert_id];
        } else {
            return ["error" => "Error al crear el usuario: " . $this->conexion->error];
        }
    }
    
    // Actualizar un usuario existente
    public function actualizar($id, $nombre, $apellido, $email, $username, $telefono = null, $tipo_usuario = null, $activo = true) {
        // Verificar si el email o username ya existen para otro usuario
        $stmt = $this->conexion->prepare("SELECT id FROM tbl_usuarios WHERE (username = ? OR email = ?) AND id != ?");
        $stmt->bind_param("ssi", $username, $email, $id);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            return ["error" => "El nombre de usuario o el correo electrónico ya están en uso por otro usuario."];
        }
        
        // Actualizar usuario
        $sql = "UPDATE tbl_usuarios SET nombre = ?, apellido = ?, email = ?, username = ?, telefono = ?";
        $params = [$nombre, $apellido, $email, $username, $telefono];
        $types = "sssss";
        
        if ($tipo_usuario !== null) {
            $sql .= ", tipo_usuario = ?";
            $params[] = $tipo_usuario;
            $types .= "s";
        }
        
        $sql .= ", activo = ? WHERE id = ?";
        $params[] = $activo ? 1 : 0;
        $params[] = $id;
        $types .= "ii";
        
        $stmt = $this->conexion->prepare($sql);
        $stmt->bind_param($types, ...$params);
        
        if ($stmt->execute()) {
            return ["success" => "Usuario actualizado exitosamente."];
        } else {
            return ["error" => "Error al actualizar el usuario: " . $this->conexion->error];
        }
    }
    
    // Cambiar contraseña
    public function cambiarPassword($id, $password) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $this->conexion->prepare("UPDATE tbl_usuarios SET password = ? WHERE id = ?");
        $stmt->bind_param("si", $hashed_password, $id);
        
        if ($stmt->execute()) {
            return ["success" => "Contraseña actualizada exitosamente."];
        } else {
            return ["error" => "Error al actualizar la contraseña: " . $this->conexion->error];
        }
    }
    
    // Eliminar un usuario
    public function eliminar($id) {
        $stmt = $this->conexion->prepare("DELETE FROM tbl_usuarios WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            return ["success" => "Usuario eliminado exitosamente."];
        } else {
            return ["error" => "Error al eliminar el usuario: " . $this->conexion->error];
        }
    }
    
    // Autenticar usuario
    public function autenticar($username, $password) {
        $stmt = $this->conexion->prepare("SELECT id, nombre, apellido, email, username, password, tipo_usuario, activo FROM tbl_usuarios WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $resultado = $stmt->get_result();
        
        if ($resultado->num_rows === 1) {
            $usuario = $resultado->fetch_assoc();
            
            if (!$usuario['activo']) {
                return ["error" => "Esta cuenta está desactivada. Contacte al administrador."];
            }
            
            if (password_verify($password, $usuario['password'])) {
                // Eliminar la contraseña del array antes de devolverlo
                unset($usuario['password']);
                return ["success" => "Inicio de sesión exitoso.", "usuario" => $usuario];
            } else {
                return ["error" => "Contraseña incorrecta."];
            }
        } else {
            return ["error" => "Usuario no encontrado."];
        }
    }
}
?>