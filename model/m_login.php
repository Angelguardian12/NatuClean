
<?php
    session_start();
    include("../config/c_conexion.php");

    if ($_SERVER["REQUEST_METHOD"] == "GET") {
        $username = $_GET["username"];
        $password = $_GET["password"];

        // Validar que los campos no estén vacíos
        if (empty($username) || empty($password)) {
            echo "Por favor, complete todos los campos.";
            exit();
        }

        // Buscar el usuario en la base de datos
        $stmt = $conexion->prepare("SELECT id, username, password FROM tbl_usuarios WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->bind_result($id, $db_username, $hashed_password);
        $stmt->fetch();

        if ($stmt->num_rows == 1) {
            // Verificar la contraseña
            if (password_verify($password, $hashed_password)) {
                $_SESSION["user_id"] = $id;
                $_SESSION["username"] = $db_username;
                echo "Inicio de sesión exitoso. ¡Bienvenido, " . $db_username . "!";
            } else {
                echo "Contraseña incorrecta.";
            }
        } else {
            echo "Usuario no encontrado.";
        }
        $stmt->close();
    }
    $conexion->close();
?>

