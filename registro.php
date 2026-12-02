
<?php
include("conexion.php");

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nombre = trim($_POST["nombre"]);
    $correo = trim($_POST["correo"]);
    $password = $_POST["password"];

    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $mensaje = "Ingresa un correo válido.";
    } elseif (strlen($password) < 8) {
        $mensaje = "La contraseña debe tener al menos 8 caracteres.";
    } else {

        $consulta = $conexion->prepare(
            "SELECT id_usuario FROM usuarios WHERE correo = ?"
        );
        $consulta->bind_param("s", $correo);
        $consulta->execute();
        $consulta->store_result();

        if ($consulta->num_rows > 0) {
            $mensaje = "Este correo ya está registrado.";
        } else {

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $insertar = $conexion->prepare(
                "INSERT INTO usuarios (nombre, correo, contraseña) VALUES (?, ?, ?)"
            );

            $insertar->bind_param("sss", $nombre, $correo, $hash);

            if ($insertar->execute()) {
                header("Location: login.php");
                exit;
            } else {
                $mensaje = "No se pudo completar el registro.";
            }

            $insertar->close();
        }

        $consulta->close();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Crear cuenta</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="formulario">
    <h1>Crear cuenta</h1>
    <p>Regístrate para acceder a Ciberseguridad.</p>

    <form method="POST">
        <input type="text" name="nombre" placeholder="Nombre completo" required>

        <input type="email" name="correo" placeholder="Correo electrónico" required>

        <input type="password" name="password" placeholder="Contraseña" minlength="8" required>

        <button type="submit">Registrarme</button>
    </form>

    <p><?php echo htmlspecialchars($mensaje); ?></p>

    <p>¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
</div>

</body>
</html>
