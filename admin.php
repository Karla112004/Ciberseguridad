<?php
session_start();

$admins = ["prueba@gmail.com"];

if (!isset($_SESSION["id_usuario"])) {
    header("Location: login.php");
    exit;
}

if (!in_array(strtolower($_SESSION["correo"] ?? ""), $admins, true)) {
    header("Location: ciberseguridad.php");
    exit;
}

include("conexion.php");

$mensaje = "";

// SUBIR IMAGEN
function subirImagen($archivo, $imagenActual = "") {

    if (!isset($archivo) || $archivo["error"] == UPLOAD_ERR_NO_FILE) {
        return $imagenActual;
    }

    if ($archivo["error"] != UPLOAD_ERR_OK) {
        return false;
    }

    if ($archivo["size"] > 5 * 1024 * 1024) {
        return false;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $archivo["tmp_name"]);
    finfo_close($finfo);

    $tipos = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp",
        "image/gif" => "gif"
    ];

    if (!isset($tipos[$mime])) {
        return false;
    }

    $carpeta = "uploads/";

    if (!is_dir($carpeta)) {
        mkdir($carpeta, 0777, true);
    }

    $nombre = uniqid("img_") . "." . $tipos[$mime];
    $ruta = $carpeta . $nombre;

    if (move_uploaded_file($archivo["tmp_name"], $ruta)) {
        return $ruta;
    }

    return false;
}

// AGREGAR CONTENIDO
if (isset($_POST["agregar"])) {

    $seccion = $_POST["seccion"];
    $tipo = $_POST["tipo"];
    $titulo = $_POST["titulo"];
    $contenido = $_POST["contenido"];
    $enlace = $_POST["enlace"];

    $imagen = subirImagen($_FILES["imagen"]);

    $tiposPermitidos = [
        "inicio" => "texto",
        "proteccion" => "tabla",
        "importancia" => "lista",
        "amenazas" => "tarjeta"
    ];

    if ($imagen === false) {
        $mensaje = "La imagen no es válida o supera los 5 MB.";

    } elseif (isset($tiposPermitidos[$seccion]) &&
        $tiposPermitidos[$seccion] === $tipo) {

        $sql = "INSERT INTO elementos_web
                (seccion, tipo, titulo, contenido, imagen, enlace)
                VALUES (?, ?, ?, ?, ?, ?)";

        $stmt = $conexion->prepare($sql);

        $stmt->bind_param(
            "ssssss",
            $seccion,
            $tipo,
            $titulo,
            $contenido,
            $imagen,
            $enlace
        );

        if ($stmt->execute()) {
            $mensaje = "Elemento agregado correctamente.";
        }

    } else {
        $mensaje = "La sección y el tipo no coinciden.";
    }
}

// EDITAR CONTENIDO
if (isset($_POST["guardar"])) {

    $id = (int)$_POST["id"];
    $titulo = $_POST["titulo"];
    $contenido = $_POST["contenido"];
    $enlace = $_POST["enlace"];
    $imagenActual = $_POST["imagen_actual"];

    $imagen = subirImagen($_FILES["imagen"], $imagenActual);

    if ($imagen === false) {
        $mensaje = "Imagen inválida o demasiado grande.";

    } else {

        $sql = "UPDATE elementos_web
                SET titulo=?, contenido=?, imagen=?, enlace=?
                WHERE id=?";

        $stmt = $conexion->prepare($sql);

        $stmt->bind_param(
            "ssssi",
            $titulo,
            $contenido,
            $imagen,
            $enlace,
            $id
        );

        if ($stmt->execute()) {
            $mensaje = "Cambios guardados correctamente.";
        }
    }
}

// ELIMINAR CONTENIDO
if (isset($_POST["eliminar"])) {

    $id = (int)$_POST["id"];

    $sql = "DELETE FROM elementos_web WHERE id=?";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $mensaje = "Elemento eliminado correctamente.";
    }
}

// AGREGAR IMAGEN AL CARRUSEL
if (isset($_POST["agregar_foto"])) {

    $orden = (int)$_POST["orden"];

    if ($orden < 1) {
        $mensaje = "El orden debe ser mayor que cero.";

    } elseif (
        !isset($_FILES["foto_carrusel"]) ||
        $_FILES["foto_carrusel"]["error"] == UPLOAD_ERR_NO_FILE
    ) {
        $mensaje = "Selecciona una imagen.";

    } else {

        $imagen = subirImagen($_FILES["foto_carrusel"]);

        if ($imagen === false) {
            $mensaje = "Imagen inválida o superior a 5 MB.";

        } else {

            $sql = "INSERT INTO carrusel (imagen, orden)
                    VALUES (?, ?)";

            $stmt = $conexion->prepare($sql);
            $stmt->bind_param("si", $imagen, $orden);

            if ($stmt->execute()) {
                $mensaje = "Imagen agregada al carrusel correctamente.";
            }
        }
    }
}

// EDITAR IMAGEN DEL CARRUSEL
if (isset($_POST["guardar_foto"])) {

    $id = (int)$_POST["id_carrusel"];
    $orden = (int)$_POST["orden"];

    if ($orden < 1) {
        $mensaje = "El orden debe ser mayor que cero.";

    } else {

        $consulta = $conexion->prepare(
            "SELECT imagen FROM carrusel WHERE id=?"
        );

        $consulta->bind_param("i", $id);
        $consulta->execute();

        $actual = $consulta->get_result()->fetch_assoc();

        if (!$actual) {
            $mensaje = "No se encontró la imagen.";

        } else {

            $imagen = subirImagen(
                $_FILES["foto_carrusel"],
                $actual["imagen"]
            );

            if ($imagen === false) {
                $mensaje = "Imagen inválida o superior a 5 MB.";

            } else {

                $sql = "UPDATE carrusel
                        SET imagen=?, orden=?
                        WHERE id=?";

                $stmt = $conexion->prepare($sql);

                $stmt->bind_param(
                    "sii",
                    $imagen,
                    $orden,
                    $id
                );

                if ($stmt->execute()) {
                    $mensaje = "Imagen del carrusel actualizada.";
                }
            }
        }
    }
}

// ELIMINAR IMAGEN DEL CARRUSEL
if (isset($_POST["eliminar_foto"])) {

    $id = (int)$_POST["id_carrusel"];

    $sql = "DELETE FROM carrusel WHERE id=?";

    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $mensaje = "Imagen eliminada del carrusel.";
    }
}

// CONSULTAR CONTENIDO
$resultado = $conexion->query(
    "SELECT * FROM elementos_web ORDER BY id"
);

// CONSULTAR CARRUSEL
$fotos = $conexion->query(
    "SELECT * FROM carrusel ORDER BY orden, id"
);

?>

<!DOCTYPE html>
<html lang="es">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Panel de administración</title>

<link rel="stylesheet" href="style.css">

<style>

.admin-contenedor {
    max-width: 950px;
    margin: 40px auto;
    padding: 25px;
    background: #111F30;
    border: 1px solid #26394D;
    border-radius: 12px;
}

.admin-contenedor h1,
.admin-contenedor h2 {
    color: #A3FF12;
    font-family: 'Orbitron', sans-serif;
    margin-bottom: 20px;
}

.admin-contenedor label {
    display: block;
    margin-top: 15px;
    color: #F2F7FC;
}

.admin-contenedor input,
.admin-contenedor select,
.admin-contenedor textarea {
    width: 100%;
    padding: 12px;
    margin-top: 6px;
    background: #070D16;
    color: white;
    border: 1px solid #26394D;
    border-radius: 6px;
}

.admin-contenedor button {
    padding: 12px 20px;
    margin-top: 18px;
    border: none;
    border-radius: 6px;
    background: #A3FF12;
    color: #070D16;
    font-weight: bold;
    cursor: pointer;
}

.admin-contenedor .eliminar {
    background: #D94343;
    color: white;
}

.mensaje-admin {
    color: #A3FF12;
    margin-bottom: 20px;
}

.previsualizacion {
    width: 220px;
    max-width: 100%;
    margin-top: 12px;
    border-radius: 8px;
    border: 1px solid #26394D;
}

.tarjeta-carrusel {
    border: 1px solid #26394D;
    padding: 20px;
    margin-bottom: 20px;
    border-radius: 8px;
}

.tarjeta-carrusel img {
    width: 300px;
    max-width: 100%;
    height: 150px;
    object-fit: cover;
    margin-top: 12px;
    border-radius: 8px;
}

.texto-ayuda {
    color: #AABBCD;
    font-size: 13px;
}

</style>

</head>

<body>

<div class="admin-contenedor">

    <h1>Panel de administración</h1>

    <?php if ($mensaje != "") { ?>

        <p class="mensaje-admin">
            <?php echo htmlspecialchars($mensaje); ?>
        </p>

    <?php } ?>


    <!-- AGREGAR CONTENIDO -->

    <h2>Agregar contenido</h2>

    <form method="POST" enctype="multipart/form-data">

        <label>Sección:</label>

        <select name="seccion" id="seccion"
                required onchange="actualizarTipo()">

            <option value="inicio">Inicio</option>
            <option value="proteccion">Protección</option>
            <option value="importancia">Importancia</option>
            <option value="amenazas">Amenazas</option>

        </select>

        <label>Tipo:</label>

        <select name="tipo" id="tipo" required>
            <option value="texto">Texto</option>
        </select>

        <label>Título:</label>

        <input type="text" name="titulo" required>

        <label>Contenido:</label>

        <textarea name="contenido" rows="5"></textarea>

        <label>Seleccionar imagen:</label>

        <input type="file" name="imagen"
               accept="image/jpeg,image/png,image/webp,image/gif">

        <p class="texto-ayuda">
            Máximo 5 MB. Formatos JPG, PNG, WEBP y GIF.
        </p>

        <label>Enlace:</label>

        <input type="text" name="enlace">

        <button type="submit" name="agregar">
            Agregar contenido
        </button>

    </form>


    <hr style="margin:30px 0; border-color:#26394D;">


    <!-- ADMINISTRAR CARRUSEL -->

    <h2>Galería digital - Carrusel</h2>

    <p style="color:#F2F7FC;">
        Administra las imágenes que aparecen en el carrusel
        de la página principal.
    </p>

    <form method="POST" enctype="multipart/form-data">

        <label>Seleccionar nueva imagen:</label>

        <input type="file"
               name="foto_carrusel"
               accept="image/jpeg,image/png,image/webp,image/gif"
               required>

        <p class="texto-ayuda">
            Máximo 5 MB. Formatos JPG, PNG, WEBP y GIF.
        </p>

        <label>Orden de aparición:</label>

        <input type="number"
               name="orden"
               min="1"
               placeholder="Ejemplo: 8"
               required>

        <button type="submit" name="agregar_foto">
            Agregar imagen al carrusel
        </button>

    </form>


    <hr style="margin:30px 0; border-color:#26394D;">


    <h2>Imágenes actuales del carrusel</h2>

    <?php if ($fotos->num_rows > 0) { ?>

        <?php while ($foto = $fotos->fetch_assoc()) { ?>

            <form method="POST"
                  enctype="multipart/form-data"
                  class="tarjeta-carrusel">

                <input type="hidden"
                       name="id_carrusel"
                       value="<?php echo $foto["id"]; ?>">

                <strong style="color:#A3FF12;">
                    Imagen ID: <?php echo $foto["id"]; ?>
                </strong>

                <br>

                <img src="<?php echo htmlspecialchars($foto["imagen"]); ?>"
                     alt="Imagen del carrusel">

                <p class="texto-ayuda">
                    <?php echo htmlspecialchars($foto["imagen"]); ?>
                </p>

                <label>Seleccionar otra imagen:</label>

                <input type="file"
                       name="foto_carrusel"
                       accept="image/jpeg,image/png,image/webp,image/gif">

                <label>Orden de aparición:</label>

                <input type="number"
                       name="orden"
                       min="1"
                       value="<?php echo $foto["orden"]; ?>"
                       required>

                <button type="submit" name="guardar_foto">
                    Guardar cambios
                </button>

                <button type="submit"
                        name="eliminar_foto"
                        class="eliminar"
                        onclick="return confirm('¿Seguro que deseas eliminar esta imagen del carrusel?');">

                    Eliminar imagen

                </button>

            </form>

        <?php } ?>

    <?php } else { ?>

        <p style="color:#F2F7FC;">
            Todavía no hay imágenes registradas en el carrusel.
        </p>

    <?php } ?>


    <hr style="margin:30px 0; border-color:#26394D;">


    <!-- EDITAR Y ELIMINAR CONTENIDO -->

    <h2>Editar o eliminar contenido</h2>

    <?php while ($fila = $resultado->fetch_assoc()) { ?>

        <form method="POST"
              enctype="multipart/form-data"
              style="border:1px solid #26394D; padding:20px; margin-bottom:20px; border-radius:8px;">

            <strong style="color:#A3FF12;">

                <?php echo htmlspecialchars($fila["seccion"]); ?>

                -

                <?php echo htmlspecialchars($fila["titulo"]); ?>

            </strong>

            <input type="hidden"
                   name="id"
                   value="<?php echo $fila["id"]; ?>">

            <input type="hidden"
                   name="imagen_actual"
                   value="<?php echo htmlspecialchars($fila["imagen"]); ?>">

            <label>Título:</label>

            <input type="text"
                   name="titulo"
                   value="<?php echo htmlspecialchars($fila["titulo"]); ?>"
                   required>

            <label>Contenido:</label>

            <textarea name="contenido" rows="5"><?php
                echo htmlspecialchars($fila["contenido"]);
            ?></textarea>

            <label>Imagen actual:</label>

            <?php if (!empty($fila["imagen"])) { ?>

                <img class="previsualizacion"
                     src="<?php echo htmlspecialchars($fila["imagen"]); ?>"
                     alt="Imagen actual">

            <?php } else { ?>

                <p style="color:#AABBCD;">
                    Este elemento no tiene imagen.
                </p>

            <?php } ?>

            <label>Seleccionar nueva imagen:</label>

            <input type="file"
                   name="imagen"
                   accept="image/jpeg,image/png,image/webp,image/gif">

            <p class="texto-ayuda">
                Si no seleccionas una imagen, se conservará la actual.
            </p>

            <label>Enlace:</label>

            <input type="text"
                   name="enlace"
                   value="<?php echo htmlspecialchars($fila["enlace"]); ?>">

            <button type="submit" name="guardar">
                Guardar cambios
            </button>

            <button type="submit"
                    name="eliminar"
                    class="eliminar"
                    onclick="return confirm('¿Seguro que deseas eliminar este elemento?');">

                Eliminar

            </button>

        </form>

    <?php } ?>


    <a href="ciberseguridad.php" style="color:#A3FF12;">
        Ver página principal
    </a>

    <br><br>

    <a href="cerrar_sesion.php" style="color:#A3FF12;">
        Cerrar sesión
    </a>

</div>


<script>

function actualizarTipo() {

    let seccion = document.getElementById("seccion").value;
    let tipo = document.getElementById("tipo");

    let tipos = {
        inicio: "texto",
        proteccion: "tabla",
        importancia: "lista",
        amenazas: "tarjeta"
    };

    tipo.innerHTML = "";

    let opcion = document.createElement("option");

    opcion.value = tipos[seccion];
    opcion.textContent = tipos[seccion];

    tipo.appendChild(opcion);
}

actualizarTipo();

</script>

</body>
</html>