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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta | La Ciberseguridad</title>
    <link rel="stylesheet" href="login.css">
</head>
<body class="pagina-login">

<div class="pantalla-login">

    <section class="panel-izquierdo">

        <div class="marca">
            <span class="marca-icono">◆</span>
            LA CIBERSEGURIDAD
        </div>

        <div class="contenido-izquierdo">

            <div class="escudo">
                <svg viewBox="0 0 120 140" width="115" height="135"
                fill="none" xmlns="http://www.w3.org/2000/svg">

                    <path d="M60 5 L108 23 V65
                    C108 99 83 122 60 135
                    C37 122 12 99 12 65 V23 Z"
                    stroke="#A3FF12" stroke-width="4"/>

                    <path d="M60 18 L96 31 V64
                    C96 88 79 108 60 120
                    C41 108 24 88 24 64 V31 Z"
                    fill="#A3FF12" fill-opacity="0.14"/>

                    <path d="M40 67 L54 81 L82 51"
                    stroke="#A3FF12" stroke-width="6"
                    stroke-linecap="round"
                    stroke-linejoin="round"/>

                </svg>
            </div>

            <h1>Únete a la protección digital</h1>

            <p>
                Crea tu cuenta para acceder a todos los contenidos,
                medidas de prevención y herramientas de ciberseguridad.
            </p>

            <div class="etiqueta-seguridad">
                <span></span>
                REGISTRO SEGURO Y CIFRADO
            </div>

        </div>

        <div class="pie-izquierdo">
            SEGURIDAD · TECNOLOGÍA · PROTECCIÓN
        </div>

    </section>

    <section class="panel-derecho">

        <div class="formulario-login">

            <div class="icono-login">
                <span>+</span>
            </div>

            <h2>Crear cuenta</h2>

            <p class="descripcion-login">
                Completa tus datos para registrarte en La Ciberseguridad.
            </p>

            <form method="POST">

                <div class="grupo-campo">
                    <label>Nombre completo</label>
                    <input
                        type="text"
                        name="nombre"
                        placeholder="Ej. Karla López"
                        value="<?php echo htmlspecialchars($_POST['nombre'] ?? ''); ?>"
                        required
                    >
                </div>

                <div class="grupo-campo">
                    <label>Correo electrónico</label>
                    <input
                        type="email"
                        name="correo"
                        placeholder="ejemplo@correo.com"
                        value="<?php echo htmlspecialchars($_POST['correo'] ?? ''); ?>"
                        required
                    >
                </div>

                <div class="grupo-campo">
                    <label>Contraseña (mínimo 8 caracteres)</label>
                    <input
                        type="password"
                        name="password"
                        placeholder="Crea una contraseña segura"
                        minlength="8"
                        required
                    >
                </div>

                <button type="submit">
                    REGISTRARME
                    <span>→</span>
                </button>

            </form>

            <?php if ($mensaje != ""): ?>
                <p class="error-login">
                    <?php echo htmlspecialchars($mensaje); ?>
                </p>
            <?php endif; ?>

            <div class="enlace-registro">
                ¿Ya tienes cuenta?
                <a href="login.php">Inicia sesión aquí</a>
            </div>

            <div class="aviso-seguridad">
                <span>🔒</span>
                Tus contraseñas se guardan cifradas
            </div>

        </div>

    </section>

</div>

</body>
</html>