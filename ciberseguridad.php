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

function youtubeEmbedUrl($url) {
    $url = trim((string)$url);
    if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/', $url, $m)) {
        return "https://www.youtube.com/embed/" . $m[1];
    }
    return "https://www.youtube.com/embed/gzq-HLr_ymI";
}

function youtubeWatchUrl($url) {
    $url = trim((string)$url);
    if (preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/', $url, $m)) {
        return "https://www.youtube.com/watch?v=" . $m[1];
    }
    return "https://www.youtube.com/watch?v=gzq-HLr_ymI";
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

$videoItem = null;
$resVideo = $conexion->query("SELECT * FROM elementos_web WHERE seccion = 'video' ORDER BY id LIMIT 1");
if ($resVideo && $resVideo->num_rows > 0) {
    $videoItem = $resVideo->fetch_assoc();
}
$videoTitulo = $videoItem["titulo"] ?? "¿Qué es la ciberseguridad?";
$videoDesc   = $videoItem["contenido"] ?? "Aprende en pocos minutos cómo proteger tu información personal y los fundamentos de la seguridad informática.";
$videoRawUrl = $videoItem["enlace"] ?? "https://www.youtube.com/watch?v=gzq-HLr_ymI";
$videoEmbed  = youtubeEmbedUrl($videoRawUrl);
$videoWatch  = youtubeWatchUrl($videoRawUrl);

$pilaresLista = [];
$resPilares = $conexion->query("SELECT * FROM elementos_web WHERE seccion = 'pilares' ORDER BY id");
if ($resPilares) {
    while ($pRow = $resPilares->fetch_assoc()) {
        $pilaresLista[] = $pRow;
    }
}
if (empty($pilaresLista)) {
    $pilaresLista = [
        ["titulo" => "Confidencialidad", "contenido" => "Garantiza que solo las personas autorizadas puedan acceder a tus datos mediante cifrado, contraseñas robustas y control de accesos.", "enlace" => ""],
        ["titulo" => "Integridad", "contenido" => "Asegura que la información no sea alterada ni manipulada sin permiso durante su almacenamiento o envío por internet.", "enlace" => ""],
        ["titulo" => "Disponibilidad", "contenido" => "Mantiene sistemas, respaldos y servicios funcionando sin interrupciones ante fallas técnicas o ataques de denegación (DDoS).", "enlace" => ""],
        ["titulo" => "Autenticación (2FA)", "contenido" => "Verifica la identidad real del usuario combinando algo que sabes (contraseña) con un segundo factor en tu teléfono o llave física.", "enlace" => ""]
    ];
}

$quizLista = [];
$resQuiz = $conexion->query("SELECT * FROM elementos_web WHERE seccion = 'quiz' ORDER BY id");
if ($resQuiz) {
    while ($qRow = $resQuiz->fetch_assoc()) {
        $quizLista[] = $qRow;
    }
}
if (empty($quizLista)) {
    $quizLista = [
        ["id" => 1, "titulo" => 'Recibes un correo urgente de tu "banco" pidiendo tu contraseña en un enlace extraño. ¿Qué haces?', "contenido" => "No hago clic; verifico el remitente y entro directo desde la app oficial. | Entro rápido al enlace para que no bloqueen mi cuenta."],
        ["id" => 2, "titulo" => "¿Cuál es la mejor protección adicional además de una contraseña fuerte?", "contenido" => "Activar la verificación en dos pasos (2FA). | Usar la misma contraseña en todas mis redes para no olvidarla."],
        ["id" => 3, "titulo" => "Al conectarte a un Wi-Fi público en una cafetería, ¿qué conviene evitar?", "contenido" => "Hacer operaciones bancarias o iniciar sesión sin VPN ni HTTPS. | Leer noticias públicas."]
    ];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ciberseguridad | Seguridad Digital</title>
    <link rel="stylesheet" href="style.css?v=4">
    <style>
        .user-chip {
            font-size: 0.85rem;
            color: var(--verde);
            background: rgba(163, 255, 18, 0.08);
            border: 1px solid rgba(163, 255, 18, 0.3);
            padding: 6px 12px;
            border-radius: 999px;
            font-weight: 600;
        }
        /* VIDEO + PILARES */
        .video-grid {
            display: grid;
            grid-template-columns: 1.35fr 1fr;
            gap: 26px;
            align-items: start;
        }
        .video-frame-wrap {
            position: relative;
            width: 100%;
            padding-top: 56.25%;
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid rgba(163, 255, 18, 0.4);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.4);
            background: #050A10;
        }
        .video-frame-wrap iframe {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            border: 0;
        }
        .pilares-stack {
            display: grid;
            gap: 14px;
        }
        .pilar-card {
            background: linear-gradient(145deg, #142437, #0D1928);
            border: 1px solid var(--borde);
            border-left: 3px solid var(--verde);
            border-radius: 10px;
            padding: 16px 18px;
        }
        .pilar-card h3 {
            font-family: 'Orbitron', sans-serif;
            font-size: 0.95rem;
            color: var(--verde);
            margin-bottom: 5px;
        }
        .pilar-card p {
            font-size: 0.9rem;
            color: var(--texto);
            margin: 0;
        }
        /* BUSCADOR TABLA */
        .tabla-buscador {
            width: min(420px, 100%);
            padding: 12px 15px;
            margin-bottom: 16px;
            border-radius: 8px;
            border: 1px solid var(--borde);
            background: #0B1523;
            color: var(--blanco);
            font-size: 0.94rem;
        }
        .tabla-buscador:focus {
            outline: none;
            border-color: var(--verde);
        }
        /* HERRAMIENTAS INTERACTIVAS */
        .tools-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
        }
        .tool-card {
            background: linear-gradient(145deg, #142437, #0D1928);
            border: 1px solid var(--borde);
            border-top: 3px solid var(--verde);
            border-radius: 14px;
            padding: 26px;
        }
        .tool-card h3 {
            font-family: 'Orbitron', sans-serif;
            font-size: 1.1rem;
            color: var(--blanco);
            margin-bottom: 8px;
        }
        .tool-card p.tool-sub {
            color: var(--texto);
            font-size: 0.92rem;
            margin-bottom: 16px;
        }
        .pass-input-row {
            display: flex;
            gap: 10px;
            margin-bottom: 12px;
        }
        .pass-input-row input {
            flex: 1;
            padding: 12px 14px;
            border-radius: 8px;
            border: 1px solid var(--borde);
            background: #070D16;
            color: var(--blanco);
            font-size: 0.95rem;
        }
        .pass-input-row input:focus { outline: none; border-color: var(--verde); }
        .btn-mini {
            padding: 10px 14px;
            border-radius: 8px;
            border: none;
            background: var(--verde);
            color: #07100A;
            font-weight: 800;
            font-size: 0.84rem;
            cursor: pointer;
            white-space: nowrap;
        }
        .btn-mini:hover { background: var(--verde-oscuro); }
        .strength-bar {
            height: 9px;
            border-radius: 999px;
            background: #070D16;
            overflow: hidden;
            margin-bottom: 8px;
        }
        .strength-fill {
            height: 100%;
            width: 0%;
            transition: width 0.3s ease, background 0.3s ease;
        }
        .strength-label {
            font-family: 'Orbitron', sans-serif;
            font-size: 0.82rem;
            margin-bottom: 12px;
            color: var(--texto);
        }
        .check-reqs {
            list-style: none;
            display: grid;
            gap: 6px;
            font-size: 0.88rem;
            color: #8EA4BA;
        }
        .check-reqs li.ok { color: var(--verde); font-weight: 600; }
        /* QUIZ */
        .quiz-q {
            margin-bottom: 14px;
            padding-bottom: 12px;
            border-bottom: 1px solid #223549;
        }
        .quiz-q p {
            color: var(--blanco);
            font-size: 0.92rem;
            font-weight: 600;
            margin-bottom: 8px;
        }
        .quiz-q label {
            display: block;
            color: var(--texto);
            font-size: 0.88rem;
            margin-bottom: 5px;
            cursor: pointer;
        }
        .quiz-result {
            margin-top: 14px;
            font-family: 'Orbitron', sans-serif;
            font-size: 0.92rem;
            color: var(--verde);
        }
        /* LIGHTBOX & BOTON ARRIBA */
        .lightbox {
            position: fixed;
            inset: 0;
            z-index: 2000;
            background: rgba(5, 10, 18, 0.92);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .lightbox.abierto { display: flex; }
        .lightbox img {
            max-width: 92vw;
            max-height: 85vh;
            border-radius: 12px;
            border: 2px solid var(--verde);
        }
        .lightbox-cerrar {
            position: absolute;
            top: 18px;
            right: 26px;
            background: none;
            border: none;
            color: #fff;
            font-size: 2.2rem;
            cursor: pointer;
        }
        .btn-arriba {
            position: fixed;
            bottom: 24px;
            right: 24px;
            z-index: 900;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            border: 1px solid var(--verde);
            background: rgba(7, 13, 22, 0.9);
            color: var(--verde);
            font-size: 1.2rem;
            cursor: pointer;
            display: none;
        }
        .btn-arriba.visible { display: grid; place-items: center; }
        .btn-arriba:hover { background: var(--verde); color: #07100A; }

        @media (max-width: 900px) {
            .video-grid, .tools-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>

<body>

<header>
    <nav class="navbar">
        <div class="navbar-logo">
            <a href="#inicio">CYBER<span>SECURITY</span></a>
        </div>

        <ul class="navbar-menu">
            <li class="navbar-item"><a href="#inicio" class="active">Inicio</a></li>
            <li class="navbar-item"><a href="#video-educativo">Video</a></li>
            <li class="navbar-item"><a href="#proteccion">Protección</a></li>
            <li class="navbar-item"><a href="#importancia">Importancia</a></li>
            <li class="navbar-item"><a href="#amenazas">Amenazas</a></li>
            <li class="navbar-item"><a href="#herramientas">Herramientas</a></li>
            <?php if ($esAdmin) { ?>
                <li class="navbar-item"><a href="admin.php">Panel Admin</a></li>
            <?php } ?>
            <li class="navbar-item"><span class="user-chip">👤 <?php echo htmlspecialchars($_SESSION["nombre"] ?? "Usuario"); ?></span></li>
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

    <a href="#video-educativo" class="boton-principal">
        VER VIDEO Y EXPLORAR <span>→</span>
    </a>

</section>

    <section class="seccion-slider">
        <div class="encabezado-seccion">
            <span class="etiqueta">GALERÍA DIGITAL</span>
            <h2>Explora la <span>ciberseguridad</span></h2>
            <p>Haz clic en cualquier imagen para verla en pantalla completa.</p>
        </div>

        <div class="carrusel">
            <div class="slider" id="slider">

                <?php foreach ($imagenesCarrusel as $foto) { ?>
                    <img src="<?php echo htmlspecialchars($foto['imagen']); ?>" alt="Protección digital" class="ampliable" style="cursor:zoom-in;">
                <?php } ?>

            </div>

            <button class="anterior" onclick="mover(-1)" aria-label="Imagen anterior">❮</button>
            <button class="siguiente" onclick="mover(1)" aria-label="Imagen siguiente">❯</button>
        </div>

        <div class="indicadores" id="indicadores"></div>
    </section>

    <!-- SECCIÓN DINÁMICA: VIDEO EDUCATIVO + PILARES (EDITABLE EN ADMIN) -->
    <section id="video-educativo" class="seccion-contenido">
        <div class="encabezado-seccion">
            <span class="etiqueta">RECURSO AUDIOVISUAL</span>
            <h2><?php echo htmlspecialchars($videoTitulo); ?></h2>
            <p><?php echo nl2br(htmlspecialchars($videoDesc)); ?></p>
        </div>

        <div class="video-grid">
            <div>
                <div class="video-frame-wrap">
                    <iframe src="<?php echo htmlspecialchars($videoEmbed); ?>"
                            title="<?php echo htmlspecialchars($videoTitulo); ?>"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowfullscreen></iframe>
                </div>
                <p style="margin-top:10px;font-size:0.85rem;color:#8EA4BA;">
                    ¿No carga el reproductor? <a href="<?php echo htmlspecialchars($videoWatch); ?>" target="_blank" rel="noopener noreferrer" style="color:#A3FF12;">Ver video directamente en YouTube →</a>
                </p>
            </div>

            <div class="pilares-stack">
                <?php $numP = 1; foreach ($pilaresLista as $pilar) { ?>
                    <div class="pilar-card">
                        <h3><?php echo str_pad((string)$numP, 2, "0", STR_PAD_LEFT); ?> · <?php echo htmlspecialchars($pilar["titulo"]); ?></h3>
                        <p><?php echo nl2br(htmlspecialchars($pilar["contenido"])); ?></p>
                        <?php $linkPil = enlaceSeguro($pilar["enlace"] ?? ""); ?>
                        <?php if ($linkPil !== "") { ?>
                            <p style="margin-top:8px;"><a href="<?php echo htmlspecialchars($linkPil); ?>" target="_blank" rel="noopener noreferrer" style="color:#A3FF12;font-weight:600;">Ver más →</a></p>
                        <?php } ?>
                    </div>
                <?php $numP++; } ?>
            </div>
        </div>
    </section>

    <section class="seccion-contenido" aria-label="Tabla de ciberseguridad">
        <div class="encabezado-seccion">
            <span class="etiqueta">PREVENCIÓN DIGITAL</span>
            <h2>Medidas de <span>protección digital</span></h2>
            <p>Filtra en tiempo real las acciones clave para mantener segura tu información.</p>
        </div>

        <input type="search" id="buscarTabla" class="tabla-buscador" placeholder="Buscar en la tabla (ej. contraseña, antivirus, red)...">

        <div class="tabla-contenedor" id="proteccion">
            <table class="mi-tabla" id="tablaProteccion">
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
                        <img src="<?php echo htmlspecialchars($fila["imagen"]); ?>"
                             alt="<?php echo htmlspecialchars($fila["titulo"]); ?>"
                             class="ampliable" style="cursor:zoom-in;">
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

    <!-- NUEVA SECCIÓN: HERRAMIENTAS INTERACTIVAS -->
    <section id="herramientas" class="seccion-contenido">
        <div class="encabezado-seccion">
            <span class="etiqueta">PRÁCTICA INTERACTIVA</span>
            <h2>Herramientas de <span>seguridad en vivo</span></h2>
            <p>Prueba qué tan fuerte es tu contraseña y evalúa tus conocimientos contra ciberataques.</p>
        </div>

        <div class="tools-grid">
            <!-- VERIFICADOR DE CONTRASEÑAS -->
            <div class="tool-card">
                <h3>Verificador de contraseñas</h3>
                <p class="tool-sub">Todo se evalúa localmente en tu navegador (no se guarda ni se envía a ningún servidor).</p>

                <div class="pass-input-row">
                    <input type="text" id="passTest" placeholder="Escribe o genera una contraseña de prueba...">
                    <button type="button" class="btn-mini" id="btnGenerarPass">Generar</button>
                </div>

                <div class="strength-bar"><div class="strength-fill" id="strengthFill"></div></div>
                <div class="strength-label" id="strengthLabel">Nivel: Sin evaluar</div>

                <ul class="check-reqs">
                    <li id="reqLen">○ Mínimo 10 caracteres</li>
                    <li id="reqMay">○ Al menos una letra mayúscula (A–Z)</li>
                    <li id="reqMin">○ Al menos una letra minúscula (a–z)</li>
                    <li id="reqNum">○ Al menos un número (0–9)</li>
                    <li id="reqSim">○ Al menos un símbolo (!@#$%*)</li>
                </ul>
            </div>

            <!-- MINI-QUIZ DE CIBERSEGURIDAD (DINÁMICO DESDE ADMIN) -->
            <div class="tool-card">
                <h3>Mini-Quiz de Ciberseguridad</h3>
                <p class="tool-sub">Responde estas <?php echo count($quizLista); ?> situaciones cotidianas y revisa tu puntaje:</p>

                <?php foreach ($quizLista as $idxQ => $qItem) {
                    $opcionesRaw = array_values(array_filter(array_map('trim', explode('|', $qItem['contenido']))));
                    $opciones = [];
                    foreach ($opcionesRaw as $oIdx => $oTxt) {
                        $opciones[] = ['texto' => $oTxt, 'ok' => ($oIdx === 0 ? '1' : '0')];
                    }
                    // Alterna el orden de manera determinística para que la correcta no quede siempre primero
                    if (count($opciones) > 1 && ($idxQ % 2 === 0)) {
                        $opciones = array_reverse($opciones);
                    }
                    $esUltima = ($idxQ === count($quizLista) - 1);
                ?>
                    <div class="quiz-q" <?php echo $esUltima ? 'style="border-bottom:none;padding-bottom:0;"' : ''; ?>>
                        <p><?php echo ($idxQ + 1) . '. ' . htmlspecialchars($qItem['titulo']); ?></p>
                        <?php foreach ($opciones as $op) { ?>
                            <label>
                                <input type="radio" name="q_<?php echo $idxQ; ?>" value="<?php echo $op['ok']; ?>">
                                <?php echo htmlspecialchars($op['texto']); ?>
                            </label>
                        <?php } ?>
                    </div>
                <?php } ?>

                <button type="button" class="btn-mini" id="btnEvaluarQuiz" data-total="<?php echo count($quizLista); ?>" style="margin-top:10px;">Ver resultado</button>
                <div class="quiz-result" id="quizResult"></div>
            </div>
        </div>
    </section>

    <footer class="pie-pagina">
        <p>CYBERSECURITY <span>•</span> Protege tu mundo digital</p>
    </footer>

</main>

<!-- VISOR LIGHTBOX -->
<div class="lightbox" id="lightbox">
    <button type="button" class="lightbox-cerrar" id="cerrarLightbox" aria-label="Cerrar">&times;</button>
    <img src="" alt="Vista ampliada" id="lightboxImg">
</div>

<button type="button" class="btn-arriba" id="btnArriba" aria-label="Volver arriba">↑</button>

<script>
    // 1. Carrusel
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
            slider.style.transform = "translateX(-" + (indice * 100) + "%)";
            document.querySelectorAll(".punto").forEach((punto, i) => {
                punto.classList.toggle("activo", i === indice);
            });
        }

        window.mover = function (direccion) { mostrar(indice + direccion); };
        mostrar(0);
        setInterval(function () { window.mover(1); }, 8000);
    } else {
        window.mover = function () {};
    }

    // 2. Buscador en vivo en tabla de Protección
    const buscarTabla = document.getElementById("buscarTabla");
    if (buscarTabla) {
        buscarTabla.addEventListener("input", () => {
            const q = buscarTabla.value.trim().toLowerCase();
            document.querySelectorAll("#tablaProteccion tbody tr").forEach(tr => {
                tr.style.display = tr.textContent.toLowerCase().includes(q) ? "" : "none";
            });
        });
    }

    // 3. Verificador y generador de contraseñas
    const passInput = document.getElementById("passTest");
    const fill = document.getElementById("strengthFill");
    const label = document.getElementById("strengthLabel");

    function evaluarPassword(val) {
        const checks = {
            reqLen: val.length >= 10,
            reqMay: /[A-Z]/.test(val),
            reqMin: /[a-z]/.test(val),
            reqNum: /[0-9]/.test(val),
            reqSim: /[^A-Za-z0-9]/.test(val)
        };
        let score = 0;
        Object.entries(checks).forEach(([id, ok]) => {
            const li = document.getElementById(id);
            if (li) {
                li.classList.toggle("ok", ok);
                li.textContent = (ok ? "✓ " : "○ ") + li.textContent.slice(2);
            }
            if (ok) score++;
        });
        const niveles = [
            { pct: "0%",   color: "#526174", txt: "Sin evaluar" },
            { pct: "22%",  color: "#ef4444", txt: "Muy débil" },
            { pct: "42%",  color: "#f97316", txt: "Débil" },
            { pct: "65%",  color: "#eab308", txt: "Media" },
            { pct: "85%",  color: "#84cc16", txt: "Fuerte" },
            { pct: "100%", color: "#A3FF12", txt: "Muy fuerte ✓" }
        ];
        const info = val.length === 0 ? niveles[0] : niveles[score];
        fill.style.width = info.pct;
        fill.style.background = info.color;
        label.textContent = "Nivel: " + info.txt;
        label.style.color = info.color;
    }

    if (passInput) {
        passInput.addEventListener("input", () => evaluarPassword(passInput.value));
    }
    const btnGen = document.getElementById("btnGenerarPass");
    if (btnGen) {
        btnGen.addEventListener("click", () => {
            const chars = "ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789!@#$%&*?";
            let pwd = "";
            for (let i = 0; i < 14; i++) {
                pwd += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            passInput.value = pwd;
            evaluarPassword(pwd);
        });
    }

    // 4. Mini-Quiz dinámico
    const btnQuiz = document.getElementById("btnEvaluarQuiz");
    if (btnQuiz) {
        btnQuiz.addEventListener("click", () => {
            const total = parseInt(btnQuiz.dataset.total || "0", 10);
            let puntos = 0;
            for (let i = 0; i < total; i++) {
                const sel = document.querySelector('input[name="q_' + i + '"]:checked');
                if (sel && sel.value === "1") puntos++;
            }
            const res = document.getElementById("quizResult");
            if (total > 0 && puntos === total) {
                res.textContent = "Puntaje: " + puntos + "/" + total + " — ¡Excelente criterio de ciberseguridad!";
            } else if (puntos >= Math.ceil(total * 0.66)) {
                res.textContent = "Puntaje: " + puntos + "/" + total + " — ¡Muy bien! Repasa un detalle y estarás blindado.";
            } else {
                res.textContent = "Puntaje: " + puntos + "/" + total + " — Revisa las medidas de protección arriba e intenta de nuevo.";
            }
        });
    }

    // 5. Lightbox para ampliar imágenes
    const lb = document.getElementById("lightbox");
    const lbImg = document.getElementById("lightboxImg");
    document.querySelectorAll(".ampliable").forEach(img => {
        img.addEventListener("click", () => {
            lbImg.src = img.src;
            lb.classList.add("abierto");
        });
    });
    document.getElementById("cerrarLightbox").addEventListener("click", () => lb.classList.remove("abierto"));
    lb.addEventListener("click", e => { if (e.target === lb) lb.classList.remove("abierto"); });

    // 6. Botón volver arriba y menú activo al hacer scroll
    const btnArriba = document.getElementById("btnArriba");
    window.addEventListener("scroll", () => {
        btnArriba.classList.toggle("visible", window.scrollY > 360);
    });
    btnArriba.addEventListener("click", () => window.scrollTo({ top: 0, behavior: "smooth" }));
</script>

</body>
</html>