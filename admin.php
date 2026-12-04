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

// Auto-sembrar Video y 4 Pilares en elementos_web si aún no existen (sin tocar JawsDB manualmente)
$resVid = $conexion->query("SELECT COUNT(*) AS c FROM elementos_web WHERE seccion = 'video'");
if ($resVid && (int)$resVid->fetch_assoc()["c"] === 0) {
    $stV = $conexion->prepare("INSERT INTO elementos_web (seccion, tipo, titulo, contenido, imagen, enlace) VALUES ('video', 'video', ?, ?, '', ?)");
    $tV = "¿Qué es la ciberseguridad?";
    $cV = "Aprende en pocos minutos cómo proteger tu información personal y los fundamentos de la seguridad informática.";
    $eV = "https://www.youtube.com/watch?v=gzq-HLr_ymI";
    $stV->bind_param("sss", $tV, $cV, $eV);
    $stV->execute();
    $stV->close();
}

$resPil = $conexion->query("SELECT COUNT(*) AS c FROM elementos_web WHERE seccion = 'pilares'");
if ($resPil && (int)$resPil->fetch_assoc()["c"] === 0) {
    $pilaresInit = [
        ["Confidencialidad", "Garantiza que solo las personas autorizadas puedan acceder a tus datos mediante cifrado, contraseñas robustas y control de accesos."],
        ["Integridad", "Asegura que la información no sea alterada ni manipulada sin permiso durante su almacenamiento o envío por internet."],
        ["Disponibilidad", "Mantiene sistemas, respaldos y servicios funcionando sin interrupciones ante fallas técnicas o ataques de denegación (DDoS)."],
        ["Autenticación (2FA)", "Verifica la identidad real del usuario combinando algo que sabes (contraseña) con un segundo factor en tu teléfono o llave física."]
    ];
    $stP = $conexion->prepare("INSERT INTO elementos_web (seccion, tipo, titulo, contenido, imagen, enlace) VALUES ('pilares', 'pilar', ?, ?, '', '')");
    foreach ($pilaresInit as $pi) {
        $stP->bind_param("ss", $pi[0], $pi[1]);
        $stP->execute();
    }
    $stP->close();
}

$resQuiz = $conexion->query("SELECT COUNT(*) AS c FROM elementos_web WHERE seccion = 'quiz'");
if ($resQuiz && (int)$resQuiz->fetch_assoc()["c"] === 0) {
    $quizInit = [
        [
            'Recibes un correo urgente de tu "banco" pidiendo tu contraseña en un enlace extraño. ¿Qué haces?',
            'No hago clic; verifico el remitente y entro directo desde la app oficial. | Entro rápido al enlace para que no bloqueen mi cuenta.'
        ],
        [
            '¿Cuál es la mejor protección adicional además de una contraseña fuerte?',
            'Activar la verificación en dos pasos (2FA). | Usar la misma contraseña en todas mis redes para no olvidarla.'
        ],
        [
            'Al conectarte a un Wi-Fi público en una cafetería, ¿qué conviene evitar?',
            'Hacer operaciones bancarias o iniciar sesión sin VPN ni HTTPS. | Leer noticias públicas.'
        ]
    ];
    $stQ = $conexion->prepare("INSERT INTO elementos_web (seccion, tipo, titulo, contenido, imagen, enlace) VALUES ('quiz', 'pregunta', ?, ?, '', '')");
    foreach ($quizInit as $qi) {
        $stQ->bind_param("ss", $qi[0], $qi[1]);
        $stQ->execute();
    }
    $stQ->close();
}

$mensaje = "";

function normalizarEnlace($url) {
    $url = trim((string)$url);
    if ($url === "") {
        return "";
    }
    if (!preg_match('/^(https?:\/\/|#|\/)/i', $url)) {
        $url = "https://" . $url;
    }
    return $url;
}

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
    $enlace = normalizarEnlace($_POST["enlace"] ?? "");

    $imagenUrl = trim($_POST["imagen_url"] ?? "");
    $imagen = subirImagen($_FILES["imagen"] ?? null, $imagenUrl);

    $tiposPermitidos = [
        "inicio" => "texto",
        "video" => "video",
        "pilares" => "pilar",
        "proteccion" => "tabla",
        "importancia" => "lista",
        "amenazas" => "tarjeta",
        "quiz" => "pregunta"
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
    $enlace = normalizarEnlace($_POST["enlace"] ?? "");
    $imagenActual = $_POST["imagen_actual"];

    $imagenUrl = trim($_POST["imagen_url"] ?? "");
    $imagenBase = ($imagenUrl !== "") ? $imagenUrl : $imagenActual;
    $imagen = subirImagen($_FILES["imagen"] ?? null, $imagenBase);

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

    $fotoUrl = trim($_POST["foto_url"] ?? "");
    $hayArchivo = isset($_FILES["foto_carrusel"]) && $_FILES["foto_carrusel"]["error"] != UPLOAD_ERR_NO_FILE;

    if ($orden < 1) {
        $mensaje = "El orden debe ser mayor que cero.";

    } elseif (!$hayArchivo && $fotoUrl === "") {
        $mensaje = "Selecciona una imagen o pega una URL de imagen.";

    } else {

        $imagen = $hayArchivo ? subirImagen($_FILES["foto_carrusel"]) : $fotoUrl;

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

            $fotoUrl = trim($_POST["foto_url"] ?? "");
            $fotoBase = ($fotoUrl !== "") ? $fotoUrl : $actual["imagen"];
            $imagen = subirImagen(
                $_FILES["foto_carrusel"] ?? null,
                $fotoBase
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
$listaElementos = [];
$resultado = $conexion->query("SELECT * FROM elementos_web ORDER BY seccion, id");
if ($resultado) {
    while ($r = $resultado->fetch_assoc()) {
        $listaElementos[] = $r;
    }
}

// CONSULTAR CARRUSEL
$listaFotos = [];
$fotos = $conexion->query("SELECT * FROM carrusel ORDER BY orden, id");
if ($fotos) {
    while ($f = $fotos->fetch_assoc()) {
        $listaFotos[] = $f;
    }
}

$tabActiva = "editar";
if (isset($_POST["agregar"])) {
    $tabActiva = "agregar";
} elseif (isset($_POST["agregar_foto"]) || isset($_POST["guardar_foto"]) || isset($_POST["eliminar_foto"])) {
    $tabActiva = "carrusel";
}

?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin | La Ciberseguridad</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .admin-nav {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: rgba(5, 12, 22, 0.94);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(163, 255, 18, 0.25);
            padding: 14px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 16px;
            flex-wrap: wrap;
        }
        .admin-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            font-family: 'Orbitron', sans-serif;
            font-weight: 800;
            font-size: 1.15rem;
            color: #F2F7FC;
            text-decoration: none;
        }
        .admin-brand span { color: #A3FF12; }
        .admin-pill {
            font-size: 0.72rem;
            letter-spacing: 1px;
            background: rgba(163, 255, 18, 0.12);
            color: #A3FF12;
            border: 1px solid rgba(163, 255, 18, 0.35);
            padding: 4px 10px;
            border-radius: 999px;
        }
        .admin-nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .admin-user {
            font-size: 0.85rem;
            color: #B7C5D6;
            padding: 6px 12px;
            background: #111F30;
            border: 1px solid #26394D;
            border-radius: 8px;
        }
        .btn-cyber {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 10px 18px;
            border-radius: 8px;
            border: 1px solid transparent;
            font-weight: 700;
            font-size: 0.88rem;
            cursor: pointer;
            text-decoration: none;
            transition: transform 0.15s, box-shadow 0.2s, background 0.2s;
        }
        .btn-cyber:hover { transform: translateY(-1px); }
        .btn-neon {
            background: #A3FF12;
            color: #07100A;
        }
        .btn-neon:hover {
            background: #8BE600;
            box-shadow: 0 0 18px rgba(163, 255, 18, 0.35);
        }
        .btn-ghost {
            background: transparent;
            color: #F2F7FC;
            border-color: #26394D;
        }
        .btn-ghost:hover {
            border-color: #A3FF12;
            color: #A3FF12;
        }
        .btn-danger {
            background: rgba(217, 67, 67, 0.16);
            color: #FF9494;
            border-color: rgba(217, 67, 67, 0.45);
        }
        .btn-danger:hover {
            background: #D94343;
            color: #ffffff;
        }

        .dashboard-wrap {
            width: min(1240px, 92%);
            margin: 34px auto 60px;
        }
        .dashboard-hero {
            margin-bottom: 24px;
        }
        .dashboard-hero h1 {
            font-family: 'Orbitron', sans-serif;
            font-size: clamp(1.5rem, 3vw, 2.1rem);
            color: #F2F7FC;
            margin-bottom: 6px;
        }
        .dashboard-hero h1 span { color: #A3FF12; }
        .dashboard-hero p { color: #B7C5D6; font-size: 0.96rem; }

        /* KPI CARDS */
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            margin-bottom: 26px;
        }
        .kpi-card {
            background: linear-gradient(145deg, #132336, #0D1928);
            border: 1px solid #26394D;
            border-top: 3px solid #A3FF12;
            border-radius: 12px;
            padding: 18px 22px;
        }
        .kpi-label {
            font-size: 0.78rem;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #8EA4BA;
            margin-bottom: 6px;
        }
        .kpi-value {
            font-family: 'Orbitron', sans-serif;
            font-size: 1.85rem;
            font-weight: 800;
            color: #F2F7FC;
        }

        /* ALERTA */
        .alert-toast {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 22px;
            background: rgba(163, 255, 18, 0.12);
            border: 1px solid rgba(163, 255, 18, 0.45);
            color: #D9FF99;
            font-weight: 600;
        }
        .alert-toast.is-error {
            background: rgba(217, 67, 67, 0.16);
            border-color: rgba(217, 67, 67, 0.5);
            color: #FFB4B4;
        }

        /* TABS */
        .tabs-bar {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 22px;
            border-bottom: 1px solid #26394D;
            padding-bottom: 14px;
        }
        .tab-trigger {
            padding: 10px 20px;
            border-radius: 9px;
            border: 1px solid #26394D;
            background: #0D1928;
            color: #B7C5D6;
            font-family: 'Orbitron', sans-serif;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }
        .tab-trigger:hover { border-color: #A3FF12; color: #F2F7FC; }
        .tab-trigger.active {
            background: #A3FF12;
            color: #07100A;
            border-color: #A3FF12;
        }
        .tab-pane { display: none; }
        .tab-pane.active { display: block; }

        /* FILTROS */
        .filter-bar {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            align-items: center;
            margin-bottom: 20px;
        }
        .filter-chip {
            padding: 7px 14px;
            border-radius: 999px;
            border: 1px solid #26394D;
            background: #111F30;
            color: #B7C5D6;
            font-size: 0.83rem;
            font-weight: 600;
            cursor: pointer;
        }
        .filter-chip.active, .filter-chip:hover {
            border-color: #A3FF12;
            color: #A3FF12;
            background: rgba(163, 255, 18, 0.08);
        }
        .filter-search {
            margin-left: auto;
            width: min(300px, 100%);
            padding: 9px 14px;
            border-radius: 9px;
            border: 1px solid #26394D;
            background: #070D16;
            color: #F2F7FC;
            font-size: 0.9rem;
        }
        .filter-search:focus { outline: none; border-color: #A3FF12; }

        /* CARDS & FORMS */
        .panel-box {
            background: linear-gradient(145deg, #132336, #0D1928);
            border: 1px solid #26394D;
            border-radius: 14px;
            padding: 26px;
            margin-bottom: 24px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.28);
        }
        .panel-box h2 {
            font-family: 'Orbitron', sans-serif;
            font-size: 1.15rem;
            color: #A3FF12;
            margin-bottom: 16px;
        }
        .cards-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }
        .item-card {
            background: linear-gradient(145deg, #132336, #0D1928);
            border: 1px solid #26394D;
            border-radius: 14px;
            padding: 22px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            transition: border-color 0.2s;
        }
        .item-card:hover { border-color: rgba(163, 255, 18, 0.45); }
        .item-card-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid #223549;
            padding-bottom: 10px;
        }
        .sec-badge {
            font-family: 'Orbitron', sans-serif;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 4px 10px;
            border-radius: 6px;
            background: rgba(163, 255, 18, 0.14);
            color: #A3FF12;
            border: 1px solid rgba(163, 255, 18, 0.3);
        }
        .id-tag {
            font-size: 0.78rem;
            color: #7F95AB;
            font-family: monospace;
        }
        .form-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }
        .field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .field label {
            font-size: 0.84rem;
            font-weight: 600;
            color: #CFE0F2;
        }
        .field input[type="text"],
        .field input[type="number"],
        .field input[type="file"],
        .field select,
        .field textarea {
            width: 100%;
            padding: 11px 13px;
            border-radius: 8px;
            border: 1px solid #26394D;
            background: #070D16;
            color: #F2F7FC;
            font-family: inherit;
            font-size: 0.92rem;
        }
        .field input:focus,
        .field select:focus,
        .field textarea:focus {
            outline: none;
            border-color: #A3FF12;
            box-shadow: 0 0 0 3px rgba(163, 255, 18, 0.1);
        }
        .help-txt {
            font-size: 0.78rem;
            color: #8EA4BA;
        }
        .preview-img {
            width: 100%;
            height: 170px;
            object-fit: cover;
            border-radius: 10px;
            border: 1px solid #26394D;
            background: #050A10;
        }
        .preview-mini {
            width: 180px;
            height: 105px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #26394D;
        }
        .card-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 6px;
        }

        @media (max-width: 900px) {
            .kpi-grid, .cards-grid, .form-grid-2 { grid-template-columns: 1fr; }
            .filter-search { margin-left: 0; width: 100%; }
        }
    </style>
</head>
<body>

<header class="admin-nav">
    <a href="ciberseguridad.php" class="admin-brand">
        ◆ CYBER<span>SECURITY</span>
        <span class="admin-pill">ADMIN</span>
    </a>

    <div class="admin-nav-actions">
        <span class="admin-user">👤 <?php echo htmlspecialchars($_SESSION["correo"] ?? $_SESSION["nombre"] ?? "Admin"); ?></span>
        <a href="ciberseguridad.php" class="btn-cyber btn-ghost">Ver página</a>
        <a href="cerrar_sesion.php" class="btn-cyber btn-danger">Cerrar sesión</a>
    </div>
</header>

<main class="dashboard-wrap">

    <div class="dashboard-hero">
        <h1>Panel de <span>Administración</span></h1>
        <p>Edita textos, tablas, listas, tarjetas y fotos del carrusel en tiempo real.</p>
    </div>

    <section class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-label">Contenidos Registrados</div>
            <div class="kpi-value"><?php echo count($listaElementos); ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Fotos en Carrusel</div>
            <div class="kpi-value"><?php echo count($listaFotos); ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label">Estado del Panel</div>
            <div class="kpi-value" style="color:#A3FF12;font-size:1.3rem;">PROTEGIDO ✓</div>
        </div>
    </section>

    <?php if ($mensaje != "") {
        $esError = stripos($mensaje, "error") !== false || stripos($mensaje, "inválid") !== false || stripos($mensaje, "no ") !== false || stripos($mensaje, "supera") !== false;
    ?>
        <div class="alert-toast <?php echo $esError ? 'is-error' : ''; ?>">
            <?php echo htmlspecialchars($mensaje); ?>
        </div>
    <?php } ?>

    <nav class="tabs-bar" role="tablist">
        <button type="button" class="tab-trigger <?php echo $tabActiva === 'editar' ? 'active' : ''; ?>" data-tab="editar">
            Editar Contenido (<?php echo count($listaElementos); ?>)
        </button>
        <button type="button" class="tab-trigger <?php echo $tabActiva === 'agregar' ? 'active' : ''; ?>" data-tab="agregar">
            + Agregar Contenido
        </button>
        <button type="button" class="tab-trigger <?php echo $tabActiva === 'carrusel' ? 'active' : ''; ?>" data-tab="carrusel">
            Galería Carrusel (<?php echo count($listaFotos); ?>)
        </button>
    </nav>

    <!-- PESTAÑA 1: EDITAR CONTENIDO -->
    <section id="pane-editar" class="tab-pane <?php echo $tabActiva === 'editar' ? 'active' : ''; ?>">
        <div class="filter-bar">
            <button type="button" class="filter-chip active" data-sec="todas">Todas</button>
            <button type="button" class="filter-chip" data-sec="inicio">Inicio</button>
            <button type="button" class="filter-chip" data-sec="proteccion">Protección</button>
            <button type="button" class="filter-chip" data-sec="importancia">Importancia</button>
            <button type="button" class="filter-chip" data-sec="amenazas">Amenazas</button>
            <button type="button" class="filter-chip" data-sec="video">Video</button>
            <button type="button" class="filter-chip" data-sec="pilares">Pilares</button>
            <button type="button" class="filter-chip" data-sec="quiz">Quiz</button>
            <input type="search" id="buscarContenido" class="filter-search" placeholder="Buscar por título o texto...">
        </div>

        <div class="cards-grid" id="gridElementos">
            <?php foreach ($listaElementos as $fila) { ?>
                <form method="POST" enctype="multipart/form-data" class="item-card"
                      data-seccion="<?php echo htmlspecialchars($fila["seccion"]); ?>">
                    <div class="item-card-head">
                        <span class="sec-badge"><?php echo htmlspecialchars($fila["seccion"]); ?> · <?php echo htmlspecialchars($fila["tipo"]); ?></span>
                        <span class="id-tag">ID #<?php echo (int)$fila["id"]; ?></span>
                    </div>

                    <input type="hidden" name="id" value="<?php echo (int)$fila["id"]; ?>">
                    <input type="hidden" name="imagen_actual" value="<?php echo htmlspecialchars($fila["imagen"]); ?>">

                    <div class="field">
                        <label>Título</label>
                        <input type="text" name="titulo" value="<?php echo htmlspecialchars($fila["titulo"]); ?>" required>
                    </div>

                    <div class="field">
                        <label>Contenido</label>
                        <textarea name="contenido" rows="4"><?php echo htmlspecialchars($fila["contenido"]); ?></textarea>
                        <?php if ($fila["seccion"] === "proteccion") { ?>
                            <span class="help-txt">Separa Objetivo | Importancia | Medidas con el símbolo |</span>
                        <?php } elseif ($fila["seccion"] === "amenazas") { ?>
                            <span class="help-txt">Usa | para separar párrafos dentro de la tarjeta.</span>
                        <?php } elseif ($fila["seccion"] === "video") { ?>
                            <span class="help-txt">En el campo Enlace de abajo pega cualquier URL de YouTube (watch?v=... o youtu.be/...).</span>
                        <?php } elseif ($fila["seccion"] === "quiz") { ?>
                            <span class="help-txt">Formato: Respuesta CORRECTA | Respuesta incorrecta (la primera siempre es la correcta; en la web se muestran mezcladas).</span>
                        <?php } ?>
                    </div>

                    <?php if ($fila["seccion"] === "proteccion") { ?>
                        <?php if (!empty($fila["imagen"])) { ?>
                            <div class="field">
                                <label>Imagen actual</label>
                                <img class="preview-mini" src="<?php echo htmlspecialchars($fila["imagen"]); ?>" alt="Vista previa">
                            </div>
                        <?php } ?>
                        <div class="form-grid-2">
                            <div class="field">
                                <label>URL de imagen (permanente en Heroku)</label>
                                <input type="text" name="imagen_url" value="<?php echo htmlspecialchars($fila["imagen"] ?? ""); ?>" placeholder="https://ejemplo.com/foto.jpg">
                                <span class="help-txt">O sube archivo local (XAMPP):</span>
                                <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp,image/gif">
                            </div>
                            <div class="field">
                                <label>Enlace</label>
                                <input type="text" name="enlace" value="<?php echo htmlspecialchars($fila["enlace"] ?? ""); ?>" placeholder="https://...">
                            </div>
                        </div>
                    <?php } else { ?>
                        <div class="field">
                            <label>Enlace</label>
                            <input type="text" name="enlace" value="<?php echo htmlspecialchars($fila["enlace"] ?? ""); ?>" placeholder="https://...">
                        </div>
                    <?php } ?>

                    <div class="card-actions">
                        <button type="submit" name="guardar" class="btn-cyber btn-neon">Guardar cambios</button>
                        <button type="submit" name="eliminar" class="btn-cyber btn-danger"
                                onclick="return confirm('¿Seguro que deseas eliminar este elemento?');">Eliminar</button>
                    </div>
                </form>
            <?php } ?>
        </div>
    </section>

    <!-- PESTAÑA 2: AGREGAR CONTENIDO -->
    <section id="pane-agregar" class="tab-pane <?php echo $tabActiva === 'agregar' ? 'active' : ''; ?>">
        <div class="panel-box">
            <h2>Agregar nuevo contenido</h2>
            <form method="POST" enctype="multipart/form-data" style="display:grid;gap:16px;">
                <div class="form-grid-2">
                    <div class="field">
                        <label>Sección</label>
                        <select name="seccion" id="seccion" required onchange="actualizarTipo()">
                            <option value="inicio">Inicio</option>
                            <option value="proteccion">Protección (Tabla)</option>
                            <option value="importancia">Importancia (Lista)</option>
                            <option value="amenazas">Amenazas (Tarjeta)</option>
                            <option value="video">Video (YouTube)</option>
                            <option value="pilares">Pilares (Tarjeta lateral)</option>
                            <option value="quiz">Quiz (Pregunta)</option>
                        </select>
                    </div>
                    <div class="field">
                        <label>Tipo automático</label>
                        <select name="tipo" id="tipo" required>
                            <option value="texto">texto</option>
                        </select>
                    </div>
                </div>

                <div class="field">
                    <label>Título</label>
                    <input type="text" name="titulo" required placeholder="Ej. Contraseñas seguras">
                </div>

                <div class="field">
                    <label>Contenido</label>
                    <textarea name="contenido" rows="5" placeholder="Escribe el texto. Para Protección usa: Objetivo | Importancia | Medidas"></textarea>
                </div>

                <div class="form-grid-2">
                    <div class="field" id="campoImagenAgregar" style="display:none;">
                        <label>URL de imagen (permanente en Heroku)</label>
                        <input type="text" name="imagen_url" placeholder="https://ejemplo.com/foto.jpg">
                        <span class="help-txt">O sube archivo local (máx. 5 MB):</span>
                        <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp,image/gif">
                    </div>
                    <div class="field">
                        <label>Enlace (opcional)</label>
                        <input type="text" name="enlace" placeholder="https://...">
                    </div>
                </div>

                <div class="card-actions">
                    <button type="submit" name="agregar" class="btn-cyber btn-neon">Agregar contenido</button>
                </div>
            </form>
        </div>
    </section>

    <!-- PESTAÑA 3: CARRUSEL -->
    <section id="pane-carrusel" class="tab-pane <?php echo $tabActiva === 'carrusel' ? 'active' : ''; ?>">
        <div class="panel-box">
            <h2>Agregar imagen al carrusel</h2>
            <form method="POST" enctype="multipart/form-data" style="display:grid;gap:14px;">
                <div class="form-grid-2">
                    <div class="field">
                        <label>URL de imagen (permanente en Heroku)</label>
                        <input type="text" name="foto_url" placeholder="https://ejemplo.com/imagen.jpg">
                        <span class="help-txt">O sube archivo local (máx. 5 MB):</span>
                        <input type="file" name="foto_carrusel" accept="image/jpeg,image/png,image/webp,image/gif">
                    </div>
                    <div class="field">
                        <label>Orden de aparición</label>
                        <input type="number" name="orden" min="1" value="<?php echo count($listaFotos) + 1; ?>" required>
                    </div>
                </div>
                <div class="card-actions">
                    <button type="submit" name="agregar_foto" class="btn-cyber btn-neon">Subir al carrusel</button>
                </div>
            </form>
        </div>

        <div class="cards-grid">
            <?php if (!empty($listaFotos)) { ?>
                <?php foreach ($listaFotos as $foto) { ?>
                    <form method="POST" enctype="multipart/form-data" class="item-card">
                        <div class="item-card-head">
                            <span class="sec-badge">Orden #<?php echo (int)$foto["orden"]; ?></span>
                            <span class="id-tag">ID #<?php echo (int)$foto["id"]; ?></span>
                        </div>

                        <input type="hidden" name="id_carrusel" value="<?php echo (int)$foto["id"]; ?>">

                        <img class="preview-img" src="<?php echo htmlspecialchars($foto["imagen"]); ?>" alt="Foto del carrusel">
                        <span class="help-txt"><?php echo htmlspecialchars($foto["imagen"]); ?></span>

                        <div class="form-grid-2">
                            <div class="field">
                                <label>URL de imagen (permanente en Heroku)</label>
                                <input type="text" name="foto_url" value="<?php echo htmlspecialchars($foto["imagen"]); ?>" placeholder="https://ejemplo.com/imagen.jpg">
                                <span class="help-txt">O sube archivo local:</span>
                                <input type="file" name="foto_carrusel" accept="image/jpeg,image/png,image/webp,image/gif">
                            </div>
                            <div class="field">
                                <label>Orden</label>
                                <input type="number" name="orden" min="1" value="<?php echo (int)$foto["orden"]; ?>" required>
                            </div>
                        </div>

                        <div class="card-actions">
                            <button type="submit" name="guardar_foto" class="btn-cyber btn-neon">Guardar</button>
                            <button type="submit" name="eliminar_foto" class="btn-cyber btn-danger"
                                    onclick="return confirm('¿Seguro que deseas eliminar esta imagen del carrusel?');">Eliminar</button>
                        </div>
                    </form>
                <?php } ?>
            <?php } else { ?>
                <div class="panel-box"><p>Todavía no hay imágenes registradas en el carrusel.</p></div>
            <?php } ?>
        </div>
    </section>

</main>

<script>
function actualizarTipo() {
    let seccion = document.getElementById("seccion").value;
    let tipo = document.getElementById("tipo");
    let tipos = {
        inicio: "texto",
        video: "video",
        pilares: "pilar",
        proteccion: "tabla",
        importancia: "lista",
        amenazas: "tarjeta",
        quiz: "pregunta"
    };
    tipo.innerHTML = "";
    let opcion = document.createElement("option");
    opcion.value = tipos[seccion];
    opcion.textContent = tipos[seccion];
    tipo.appendChild(opcion);

    let campoImg = document.getElementById("campoImagenAgregar");
    if (campoImg) {
        campoImg.style.display = (seccion === "proteccion") ? "flex" : "none";
    }
}
actualizarTipo();

// Pestañas del dashboard
document.querySelectorAll(".tab-trigger").forEach(btn => {
    btn.addEventListener("click", () => {
        const target = btn.dataset.tab;
        document.querySelectorAll(".tab-trigger").forEach(b => b.classList.toggle("active", b === btn));
        document.querySelectorAll(".tab-pane").forEach(p => p.classList.toggle("active", p.id === "pane-" + target));
    });
});

// Filtro por sección y buscador en vivo
let seccionActiva = "todas";
const buscador = document.getElementById("buscarContenido");

function filtrarElementos() {
    const q = (buscador ? buscador.value : "").trim().toLowerCase();
    document.querySelectorAll("#gridElementos .item-card").forEach(card => {
        const secOk = seccionActiva === "todas" || card.dataset.seccion === seccionActiva;
        const txtOk = card.textContent.toLowerCase().includes(q) ||
            Array.from(card.querySelectorAll("input, textarea")).some(el => (el.value || "").toLowerCase().includes(q));
        card.style.display = (secOk && txtOk) ? "" : "none";
    });
}

document.querySelectorAll(".filter-chip").forEach(chip => {
    chip.addEventListener("click", () => {
        seccionActiva = chip.dataset.sec;
        document.querySelectorAll(".filter-chip").forEach(c => c.classList.toggle("active", c === chip));
        filtrarElementos();
    });
});
if (buscador) buscador.addEventListener("input", filtrarElementos);
</script>

</body>
</html>