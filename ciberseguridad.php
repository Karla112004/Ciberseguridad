<?php
session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: login.php");
    exit;
}

include("conexion.php");

function enlaceSeguro($url) {
    $url = trim((string)$url);
    if ($url === "") {
        return "";
    }
    if (!preg_match('/^(https?:\/\/|#|\/)/i', $url)) {
        $url = "https://" . $url;
    }
    return $url;
}

$admins = ["prueba@gmail.com"];
$esAdmin = in_array(strtolower($_SESSION["correo"] ?? ""), $admins, true);

$elementosInicio = [];
$resultadoInicio = $conexion->query(
    "SELECT * FROM elementos_web
     WHERE seccion = 'inicio' AND tipo = 'texto'
     ORDER BY id"
);
if ($resultadoInicio) {
    while ($fila = $resultadoInicio->fetch_assoc()) {
        $elementosInicio[] = $fila;
    }
}

$imagenesCarrusel = [];
$resultadoCarrusel = $conexion->query("SELECT * FROM carrusel ORDER BY orden");
if ($resultadoCarrusel) {
    while ($fila = $resultadoCarrusel->fetch_assoc()) {
        $imagenesCarrusel[] = $fila;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ciberseguridad | Seguridad Digital</title>
    <link rel="stylesheet" href="style.css?v=3">
</head>

<body>

<header>
    <nav class="navbar">
        <div class="navbar-logo">
            <a href="#inicio">CYBER<span>SECURITY</span></a>
        </div>

        <ul class="navbar-menu">
            <li class="navbar-item"><a href="#inicio" class="active">Inicio</a></li>
            <li class="navbar-item"><a href="#importancia">Importancia</a></li>
            <li class="navbar-item"><a href="#proteccion">Protección</a></li>
            <li class="navbar-item"><a href="#amenazas">Amenazas</a></li>
            <?php if ($esAdmin) { ?>
                <li class="navbar-item"><a href="admin.php">Panel Admin</a></li>
            <?php } ?>
            <li class="navbar-item"><a href="cerrar_sesion.php">Cerrar sesión</a></li>
        </ul>
    </nav>
</header>

<main class="contenedor" id="inicio">

    <section class="introduccion">

    <div class="etiqueta">SEGURIDAD EN EL MUNDO DIGITAL</div>

    <?php if (!empty($elementosInicio)) { ?>
        <h1>
            <?php echo htmlspecialchars($elementosInicio[0]["titulo"]); ?>
        </h1>

        <?php foreach ($elementosInicio as $itemInicio) { ?>
            <?php if (!empty($itemInicio["contenido"])) { ?>
                <p><?php echo nl2br(htmlspecialchars($itemInicio["contenido"])); ?></p>
            <?php } ?>
            <?php $linkInicio = enlaceSeguro($itemInicio["enlace"] ?? ""); ?>
            <?php if ($linkInicio !== "") { ?>
                <p><a href="<?php echo htmlspecialchars($linkInicio); ?>" target="_blank" rel="noopener noreferrer" style="color:#A3FF12;font-weight:600;">Ver más información →</a></p>
            <?php } ?>
        <?php } ?>
    <?php } else { ?>
        <h1>La Ciberseguridad</h1>
        <p>Agrega textos en la sección de inicio desde el Panel Admin.</p>
    <?php } ?>

    <a href="#importancia" class="boton-principal">
        DESCUBRE MÁS <span>→</span>
    </a>

</section>

    <section class="seccion-slider">
        <div class="encabezado-seccion">
            <span class="etiqueta">GALERÍA DIGITAL</span>
            <h2>Explora la <span>ciberseguridad</span></h2>
            <p>Conoce algunas imágenes relacionadas con la seguridad digital.</p>
        </div>

        <div class="carrusel">
            <div class="slider" id="slider">

                <?php foreach ($imagenesCarrusel as $foto) { ?>
                    <img src="<?php echo htmlspecialchars($foto['imagen']); ?>" alt="Protección digital">
                <?php } ?>

            </div>

            <button class="anterior" onclick="mover(-1)" aria-label="Imagen anterior">❮</button>
            <button class="siguiente" onclick="mover(1)" aria-label="Imagen siguiente">❯</button>
        </div>

        <div class="indicadores" id="indicadores"></div>
    </section>

    <section class="seccion-contenido" aria-label="Tabla de ciberseguridad">
        <div class="encabezado-seccion">
            <span class="etiqueta">PREVENCIÓN DIGITAL</span>
            <h2>Medidas de <span>protección digital</span></h2>
            <p>Algunas acciones que ayudan a mantener segura tu información.</p>
        </div>

        <div class="tabla-contenedor" id="proteccion">
            <table class="mi-tabla">
    <thead>
        <tr>
            <th>Ciberseguridad</th>
            <th>Objetivo</th>
            <th>Importancia</th>
            <th>Medidas</th>
            <th>Imagen</th>
        </tr>
    </thead>

    <tbody>

        <?php
        $protecciones = $conexion->query(
            "SELECT * FROM elementos_web
             WHERE seccion = 'proteccion' AND tipo = 'tabla'
             ORDER BY id"
        );

        while ($protecciones && ($fila = $protecciones->fetch_assoc())) {

            $datos = explode("|", $fila["contenido"]);
        ?>

            <tr>
                <td>
                    <?php $linkProt = enlaceSeguro($fila["enlace"] ?? ""); ?>
                    <?php if ($linkProt !== "") { ?>
                        <a href="<?php echo htmlspecialchars($linkProt); ?>" target="_blank" rel="noopener noreferrer" style="color:#A3FF12;font-weight:600;text-decoration:underline;">
                            <?php echo htmlspecialchars($fila["titulo"]); ?>
                        </a>
                    <?php } else { ?>
                        <?php echo htmlspecialchars($fila["titulo"]); ?>
                    <?php } ?>
                </td>

                <td><?php echo htmlspecialchars($datos[0] ?? ""); ?></td>

                <td><?php echo htmlspecialchars($datos[1] ?? ""); ?></td>

                <td><?php echo htmlspecialchars($datos[2] ?? ""); ?></td>

                <td>
                    <?php if (!empty($fila["imagen"])) { ?>
                        <a href="<?php echo htmlspecialchars($fila["imagen"]); ?>" target="_blank" rel="noopener noreferrer">
                            <img src="<?php echo htmlspecialchars($fila["imagen"]); ?>" alt="<?php echo htmlspecialchars($fila["titulo"]); ?>">
                        </a>
                    <?php } ?>
                </td>
            </tr>

        <?php } ?>

    </tbody>
</table>
        </div>
    </section>

    <section id="importancia" class="seccion-contenido">
        <div class="encabezado-seccion">
            <span class="etiqueta">¿POR QUÉ ES IMPORTANTE?</span>
            <h2>La importancia de la <span>ciberseguridad</span></h2>
            <p>La seguridad digital ayuda a proteger nuestra vida en Internet.</p>
        </div>

       <ul class="lista-personalizada">

    <?php
    $importancia = $conexion->query(
        "SELECT * FROM elementos_web
         WHERE seccion = 'importancia' AND tipo = 'lista'
         ORDER BY id"
    );

    while ($importancia && ($fila = $importancia->fetch_assoc())) {
    ?>

        <li>
            <?php $linkImp = enlaceSeguro($fila["enlace"] ?? ""); ?>
            <?php if ($linkImp !== "") { ?>
                <a href="<?php echo htmlspecialchars($linkImp); ?>"
                   target="_blank" rel="noopener noreferrer">
                    <strong><?php echo htmlspecialchars($fila["titulo"]); ?>:</strong>
                    <?php echo htmlspecialchars($fila["contenido"]); ?>
                </a>
            <?php } else { ?>
                <strong><?php echo htmlspecialchars($fila["titulo"]); ?>:</strong>
                <?php echo htmlspecialchars($fila["contenido"]); ?>
            <?php } ?>
        </li>

    <?php } ?>

</ul>
    </section>

    <section id="amenazas" class="seccion-contenido">
        <div class="encabezado-seccion">
            <span class="etiqueta">RIESGOS DIGITALES</span>
            <h2>Amenazas <span>informáticas</span></h2>
            <p>Conoce algunos riesgos que pueden afectar tus dispositivos y datos.</p>
        </div>

       <div class="mycontainer">

    <?php
    $amenazas = $conexion->query(
        "SELECT * FROM elementos_web
         WHERE seccion = 'amenazas' AND tipo = 'tarjeta'
         ORDER BY id"
    );

    $numero = 1;

    while ($amenazas && ($fila = $amenazas->fetch_assoc())) {

        $parrafos = explode("|", $fila["contenido"]);
    ?>

        <article>

            <div class="numero-tarjeta">
                <?php echo str_pad((string)$numero, 2, "0", STR_PAD_LEFT); ?>
            </div>

            <h3><?php echo htmlspecialchars($fila["titulo"]); ?></h3>

            <?php foreach ($parrafos as $parrafo) { ?>
                <p><?php echo htmlspecialchars($parrafo); ?></p>
            <?php } ?>

            <?php $linkAmen = enlaceSeguro($fila["enlace"] ?? ""); ?>
            <?php if ($linkAmen !== "") { ?>
                <p style="margin-top:14px;">
                    <a href="<?php echo htmlspecialchars($linkAmen); ?>" target="_blank" rel="noopener noreferrer" style="color:#A3FF12;font-weight:700;text-decoration:underline;">
                        Leer más →
                    </a>
                </p>
            <?php } ?>

        </article>

    <?php
        $numero++;
    }
    ?>

</div>
    </section>

    <footer class="pie-pagina">
        <p>CYBERSECURITY <span>•</span> Protege tu mundo digital</p>
    </footer>

</main>

<script>
    let indice = 0;

    const slider = document.getElementById("slider");
    const imagenes = slider.querySelectorAll("img");
    const indicadores = document.getElementById("indicadores");

    if (imagenes.length > 0) {
        imagenes.forEach((imagen, i) => {
            const punto = document.createElement("button");

            punto.className = "punto";
            punto.setAttribute("aria-label", "Mostrar imagen " + (i + 1));
            punto.onclick = () => mostrar(i);

            indicadores.appendChild(punto);
        });

        function mostrar(n) {
            indice = (n + imagenes.length) % imagenes.length;

            slider.style.transform =
                "translateX(-" + (indice * 100) + "%)";

            document.querySelectorAll(".punto").forEach((punto, i) => {
                punto.classList.toggle("activo", i === indice);
            });
        }

        window.mover = function (direccion) {
            mostrar(indice + direccion);
        };

        mostrar(0);

        setInterval(function () {
            window.mover(1);
        }, 8000);
    } else {
        window.mover = function () {};
    }
</script>

</body>
</html>