<?php require_once '../Conexion/conexion.php'; $pagina = 'inicio'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ColiseoCentenario</title>
    <link rel="stylesheet" href="../Estilos/estilos.css">
</head>
<body>
    <?php require_once 'encabezado.php'; ?>

    <!-- =============== banner coliseo ============================ -->
    <section class="banner">
        <img src="../Recursos/coliseo.jpg" alt="Vista del coliseo" class="banner-imagen">

        <div class="contenedor banner-texto">
            <h1 class="banner-titulo">Vive los mejores eventos en vivo</h1>
            <p class="banner-descripcion">Conciertos, lucha libre, conferencias y espectáculos.
                Aparta tus lugares y paga seguro con PayPal.</p>
            <a href="eventos.php" class="boton">Ver todos los eventos</a>
            <a href="#destacados" class="boton boton-borde">Próximos eventos</a>
        </div>
    </section>

    <!-- =============== carrusel de imágenes de eventos ============================ -->
    <?php
    $carpeta_imagenes = '../Recursos/';      // carpeta donde están los carteles
    $pagina_compra    = 'boletos.php?id=';   // página de compra + id del evento

    $destacados = consulta(
        'SELECT * FROM eventos
        WHERE activo = 1
        ORDER BY COALESCE(fecha < CURDATE(), 0), fecha IS NULL, fecha, id
        LIMIT 12'
    );
    // Solo se muestran los eventos que tienen imagen
    $destacados = $destacados ? array_filter($destacados, fn($ev) => !empty($ev['imagen'])) : [];
    ?>
    <?php if ($destacados) { ?>
    <section class="seccion" id="destacados">
        <div class="contenedor">

            <h2 class="seccion-titulo">Eventos destacados</h2>
            <p class="seccion-subtitulo">Toca una imagen para comprar tus boletos.</p>

            <div class="destacados" role="region" aria-roledescription="carrusel" aria-label="Eventos destacados">
                <div class="destacados-ventana">

                    <div class="destacados-pista">
                        <!-- genera los enlaces a la infor de cada evento de carrucel -->
                        <?php foreach ($destacados as $ev) {
                            $titulo = htmlspecialchars($ev['nombre'] ?? $ev['titulo'] ?? 'Evento');
                            $imagen = htmlspecialchars($carpeta_imagenes . $ev['imagen']);
                            $enlace = $pagina_compra . (int)$ev['id'];
                        ?>
                        <!-- genera el enlace a la pagina de compra de boletos para cada evento -->
                        <a href="<?php echo $enlace; ?>" class="destacados-slide"
                            aria-label="Comprar boletos para <?php echo $titulo; ?>">
                            <img src="<?php echo $imagen; ?>" alt="Cartel de <?php echo $titulo; ?>" class="destacados-imagen">
                            <span class="destacados-pie">
                                <span class="destacados-titulo"><?php echo $titulo; ?></span>
                                <span class="destacados-comprar">Comprar boletos</span>
                            </span>
                        </a>
                        <?php } ?>
                    </div>

                    <button type="button" class="destacados-flecha destacados-anterior"
                            aria-label="Evento anterior">&#10094;</button>
                    <button type="button" class="destacados-flecha destacados-siguiente"
                            aria-label="Evento siguiente">&#10095;</button>

                </div>

                <div class="destacados-puntos"></div>
            </div>

            <div class="seccion-final">
                <a href="eventos.php" class="boton boton-borde">Ver todos los eventos</a>
            </div>

        </div>
    </section>
    <?php } ?>

    <!-- =============== sede, fechas y pago ============================ -->
    <section class="seccion">
        <div class="contenedor">
            <h2 class="seccion-titulo">Información del recinto</h2>
            <p class="seccion-subtitulo">Todo lo que necesitas saber para asistir.</p>
            <div class="rejilla">
                <div class="compra-caja">
                    <h3 class="compra-titulo">Fechas</h3>
                    <p>Eventos del 8 de octubre al 28 de noviembre de 2026.</p>
                    <p><a href="cartelera.php" class="formulario-enlace">Ver cartelera por día y hora</a></p>
                </div>
                <div class="compra-caja">
                    <h3 class="compra-titulo">Sede</h3>
                    <p>Coliseo Centenario</p>
                    <p>Torreón, Coahuila, México</p>
                </div>
                <div class="compra-caja">
                    <h3 class="compra-titulo">Registro y pago</h3>
                    <p>Crea tu cuenta y paga tus boletos en línea.</p>
                    <a href="eventos.php" ><img src="../Recursos/paypal.svg" alt="Pagar con PayPal" class="paypal" ></a>
                    <a href="registro.php" class="boton boton-borde boton-completo">Crear cuenta</a>
                </div>
            </div>
        </div>
    </section>

    <?php require_once 'pie.php'; ?>

    <script src="../Estilos/jquery-4.0.0.min.js"></script>
    <script>
        // ===== carrusel de imágenes de eventos =====
        $(function () {
            const $carrusel = $('.destacados');
            const $pista = $carrusel.find('.destacados-pista');
            const $puntos = $carrusel.find('.destacados-puntos');
            const total = $pista.children('.destacados-slide').length;
            let actual = 0;
            let temporizador = null;

            if (total <= 1) {
                $carrusel.find('.destacados-flecha').hide();
                return;
            }

            function ir(indice) {
                actual = (indice + total) % total;
                $pista.css('transform', 'translateX(-' + (actual * 100) + '%)');
                $puntos.children().removeClass('activo').eq(actual).addClass('activo');
            }

            function detener() {
                clearInterval(temporizador);
            }

            function iniciar() {
                detener();
                // Si la persona prefiere menos movimiento, no avanza solo
                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    return;
                }
                temporizador = setInterval(function () {
                    ir(actual + 1);
                }, 5000);
            }

            // un punto por cada evento
            for (let i = 0; i < total; i++) {
                $('<button type="button" class="destacados-punto"></button>')
                    .attr('aria-label', 'Ir al evento ' + (i + 1))
                    .on('click', function () {
                        ir(i);
                        iniciar();
                    })
                    .appendTo($puntos);
            }

            $carrusel.find('.destacados-anterior').on('click', function () {
                ir(actual - 1);
                iniciar();
            });
            $carrusel.find('.destacados-siguiente').on('click', function () {
                ir(actual + 1);
                iniciar();
            });

            // se detiene mientras el mouse o el teclado están sobre el carrusel
            $carrusel.on('mouseenter focusin', detener);
            $carrusel.on('mouseleave focusout', iniciar);

            // deslizar con el dedo en el celular
            let inicioX = null;
            $carrusel.on('touchstart', function (e) {
                inicioX = e.originalEvent.touches[0].clientX;
            });
            $carrusel.on('touchend', function (e) {
                if (inicioX === null) {
                    return;
                }
                const diferencia = e.originalEvent.changedTouches[0].clientX - inicioX;
                inicioX = null;
                if (Math.abs(diferencia) > 50) {
                    ir(actual + (diferencia < 0 ? 1 : -1));
                    iniciar();
                }
            });

            ir(0);
            iniciar();
        });
    </script>
</body>
</html>