<?php
session_start();
include("conexion.php");

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $correo = trim($_POST["correo"]);
    $password = $_POST["password"];

    $consulta = $conexion->prepare(
        "SELECT id_usuario, nombre, contraseña FROM usuarios WHERE correo = ?"
    );

    $consulta->bind_param("s", $correo);
    $consulta->execute();

    $resultado = $consulta->get_result();

    if ($usuario = $resultado->fetch_assoc()) {

        if (password_verify($password, $usuario["contraseña"])) {

            $_SESSION["id_usuario"] = $usuario["id_usuario"];
            $_SESSION["nombre"] = $usuario["nombre"];
            $_SESSION["correo"] = strtolower($correo);

            header("Location: ciberseguridad.php");
            exit;

        } else {
            $mensaje = "Correo o contraseña incorrectos.";
        }

    } else {
        $mensaje = "Correo o contraseña incorrectos.";
    }

    $consulta->close();
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso | La Ciberseguridad</title>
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
                    stroke="#00D9FF" stroke-width="4"/>

                    <path d="M60 18 L96 31 V64
                    C96 88 79 108 60 120
                    C41 108 24 88 24 64 V31 Z"
                    fill="#087FC1" fill-opacity="0.2"/>

                    <path d="M40 67 L54 81 L82 51"
                    stroke="#00D9FF" stroke-width="6"
                    stroke-linecap="round"
                    stroke-linejoin="round"/>

                </svg>
            </div>

            <h1>Protege tu mundo digital</h1>

            <p>
                La seguridad de tu información comienza aquí.
                Aprende, descubre y mantente protegido
                en el mundo digital.
            </p>

            <div class="etiqueta-seguridad">
                <span></span>
                TU SEGURIDAD ES NUESTRA PRIORIDAD
            </div>

        </div>

        <div class="pie-izquierdo">
            SEGURIDAD · TECNOLOGÍA · PROTECCIÓN
        </div>

    </section>


    <section class="panel-derecho">

        <div class="formulario-login">

            <div class="icono-login">
                <span>↗</span>
            </div>

            <h2>Bienvenido</h2>

            <p class="descripcion-login">
                Ingresa tus datos para acceder a tu cuenta.
            </p>

            <form method="POST">

                <div class="grupo-campo">

                    <label>Correo electrónico</label>

                    <input
                        type="email"
                        name="correo"
                        placeholder="ejemplo@correo.com"
                        required
                    >

                </div>

                <div class="grupo-campo">

                    <label>Contraseña</label>

                    <input
                        type="password"
                        name="password"
                        placeholder="Ingresa tu contraseña"
                        required
                    >

                </div>

                <button type="submit">
                    INICIAR SESIÓN
                    <span>→</span>
                </button>

            </form>

            <?php if ($mensaje != ""): ?>
                <p class="error-login">
                    <?php echo htmlspecialchars($mensaje); ?>
                </p>
            <?php endif; ?>

            <div class="enlace-registro">
                ¿No tienes una cuenta?
                <a href="registro.php">Regístrate aquí</a>
            </div>

            <div class="aviso-seguridad">
                <span>🔒</span>
                Acceso protegido
            </div>

        </div>

    </section>

</div>

</body>
</html>