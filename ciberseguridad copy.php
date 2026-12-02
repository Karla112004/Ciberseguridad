
<?php
session_start();

if (!isset($_SESSION["id_usuario"])) {
    header("Location: login.php");
    exit;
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
            <li class="navbar-item"><a href="cerrar_sesion.php">Cerrar sesión</a></li>
        </ul>
    </nav>
</header>

<main class="contenedor" id="inicio">

    <section class="introduccion">
        <div class="etiqueta">SEGURIDAD EN EL MUNDO DIGITAL</div>

        <h1>PROTEGE TU <span>MUNDO DIGITAL</span></h1>

        <p>
            La ciberseguridad es el conjunto de métodos, herramientas y medidas
            que se utilizan para proteger los dispositivos electrónicos, las redes,
            los sistemas informáticos y la información digital frente a diferentes
            amenazas. En la actualidad, la tecnología forma parte de nuestra vida
            cotidiana, ya que utilizamos computadoras, teléfonos celulares, redes
            sociales, plataformas educativas, aplicaciones bancarias y diferentes
            servicios de Internet. Debido a esto, proteger nuestra información se
            ha convertido en una necesidad cada vez más importante.
        </p>

        <p>
            Uno de los principales objetivos de la ciberseguridad es proteger la
            información personal y evitar que personas no autorizadas puedan
            acceder a ella. Entre los datos que pueden estar en riesgo se encuentran
            nombres, fotografías, contraseñas, números telefónicos, documentos,
            información financiera y cuentas personales. Cuando esta información
            cae en manos equivocadas, puede ser utilizada para cometer fraudes,
            robo de identidad u otras actividades perjudiciales.
        </p>

        <a href="#importancia" class="boton-principal">DESCUBRE MÁS <span>→</span></a>
    </section>

    <section class="seccion-slider">
        <div class="encabezado-seccion">
            <span class="etiqueta">GALERÍA DIGITAL</span>
            <h2>Explora la <span>ciberseguridad</span></h2>
            <p>Conoce algunas imágenes relacionadas con la seguridad digital.</p>
        </div>

        <div class="carrusel">
            <div class="slider" id="slider">
                <img src="imagenes/01.jpg" alt="Protección digital">
                <img src="imagenes/images (1).jpg" alt="Seguridad de redes">
                <img src="imagenes/03.webp" alt="Protección de dispositivos">
                <img src="imagenes/04.webp" alt="Protección de datos">
                <img src="imagenes/05.jpg" alt="Seguridad de redes">
                <img src="imagenes/06.jpg" alt="Protección de dispositivos">
                <img src="imagenes/07.jpg" alt="Protección de datos">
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
                    <tr>
                        <td>Protección digital</td>
                        <td>Proteger información</td>
                        <td>Mantener los datos seguros</td>
                        <td>Contraseñas seguras</td>
                        <td>
                            <a href="images/protec.png" target="_blank" rel="noopener noreferrer">
                                <img src="images/protec.png" alt="Protección digital">
                            </a>
                        </td>
                    </tr>

                    <tr>
                        <td>Seguridad de redes</td>
                        <td>Proteger conexiones</td>
                        <td>Evitar accesos no autorizados</td>
                        <td>Usar firewall</td>
                        <td>
                            <a href="images/seg.png" target="_blank" rel="noopener noreferrer">
                                <img src="images/seg.png" alt="Seguridad de redes">
                            </a>
                        </td>
                    </tr>

                    <tr>
                        <td>Protección de dispositivos</td>
                        <td>Evitar amenazas</td>
                        <td>Mantener equipos seguros</td>
                        <td>Usar antivirus</td>
                        <td>
                            <a href="images/prot.png" target="_blank" rel="noopener noreferrer">
                                <img src="images/prot.png" alt="Protección de dispositivos">
                            </a>
                        </td>
                    </tr>

                    <tr>
                        <td>Protección de datos</td>
                        <td>Proteger información privada</td>
                        <td>Evitar pérdida de información</td>
                        <td>Hacer copias de seguridad</td>
                        <td>
                            <a href="images/datos.png" target="_blank" rel="noopener noreferrer">
                                <img src="images/datos.png" alt="Protección de datos">
                            </a>
                        </td>
                    </tr>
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
            <li>
                <a href="https://www.salesforce.com/mx/blog/ciberseguridad/"
                   target="_blank" rel="noopener noreferrer">
                    <strong>Protege la información personal:</strong> evita que datos como
                    contraseñas, fotografías y documentos sean utilizados por personas no autorizadas.
                </a>
            </li>

            <li>
                <a href="https://www.youtube.com/watch?v=FQ3BzYSuzqg&t=101s"
                   target="_blank" rel="noopener noreferrer">
                    <strong>Previene ataques informáticos:</strong> ayuda a reducir el riesgo de
                    virus, malware, phishing y otras amenazas digitales.
                </a>
            </li>

            <li>
                <a href="https://aws.amazon.com/es/what-is/cybersecurity/"
                   target="_blank" rel="noopener noreferrer">
                    <strong>Protege los dispositivos:</strong> mantiene seguras las computadoras,
                    celulares, redes y otros equipos tecnológicos.
                </a>
            </li>

            <li>
                <a href="https://latam.kaspersky.com/resource-center/definitions/what-is-internet-security"
                   target="_blank" rel="noopener noreferrer">
                    <strong>Permite usar Internet de forma segura:</strong> ayuda a navegar,
                    estudiar, trabajar y realizar actividades en línea reduciendo los riesgos.
                </a>
            </li>
        </ul>
    </section>

    <section id="amenazas" class="seccion-contenido">
        <div class="encabezado-seccion">
            <span class="etiqueta">RIESGOS DIGITALES</span>
            <h2>Amenazas <span>informáticas</span></h2>
            <p>Conoce algunos riesgos que pueden afectar tus dispositivos y datos.</p>
        </div>

        <div class="mycontainer">
            <article>
                <div class="numero-tarjeta">01</div>
                <h3>Malware</h3>
                <p>
                    El malware es un programa creado para dañar dispositivos
                    o robar información.
                </p>
                <p>
                    Puede entrar mediante archivos, aplicaciones o enlaces
                    desconocidos.
                </p>
            </article>

            <article>
                <div class="numero-tarjeta">02</div>
                <h3>Phishing</h3>
                <p>
                    El phishing utiliza mensajes o páginas falsas para
                    engañar a las personas.
                </p>
                <p>
                    Su objetivo puede ser obtener contraseñas, datos personales
                    o información bancaria.
                </p>
            </article>

            <article>
                <div class="numero-tarjeta">03</div>
                <h3>Robo de información</h3>
                <p>
                    Ocurre cuando una persona no autorizada obtiene datos
                    personales o archivos privados.
                </p>
                <p>
                    Puede suceder por contraseñas débiles, descuidos o falta
                    de medidas de seguridad.
                </p>
            </article>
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

    function mover(direccion) {
        mostrar(indice + direccion);
    }

    mostrar(0);

    setInterval(function () {
        mover(1);
    }, 8000);
</script>

</body>
</html>
