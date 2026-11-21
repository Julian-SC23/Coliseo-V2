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
            <a href="#proximos" class="boton boton-borde">Próximos eventos</a>
        </div>
    </section>

    <!-- =============== próximos ============================ -->
    <section class="seccion" id="proximos">
        <div class="contenedor">

            <h2 class="seccion-titulo">Próximos eventos</h2>
            <p class="seccion-subtitulo">Lo que viene en el Coliseo Centenario. Aparta tu lugar antes de que se agoten.</p>

            <div class="carrusel">
                <div class="carrusel-controles" hidden>
                    <button type="button" class="boton boton-borde carrusel-control carrusel-anterior"
                            aria-label="Mostrar eventos anteriores">Anterior</button>
                    <button type="button" class="boton boton-borde carrusel-control carrusel-siguiente"
                            aria-label="Mostrar eventos siguientes">Siguiente</button>
                </div>
                <div class="carrusel-ventana" role="region" aria-roledescription="carrusel"
                     aria-label="Próximos eventos" tabindex="0">
                    <div class="carrusel-pista">
                <?php
                $eventos = consulta(
                    'SELECT e.*, MIN(i.precio) AS desde, COALESCE(SUM(i.stock),0) AS disponibles
                     FROM eventos e
                     LEFT JOIN inventario i ON i.evento_id = e.id
                     WHERE e.activo = 1 AND (e.fecha >= CURDATE() OR e.fecha IS NULL)
                     GROUP BY e.id
                     ORDER BY e.fecha IS NULL, e.fecha, e.id
                     LIMIT 8'
                );
                if ($eventos) {
                    foreach ($eventos as $ev) {
                        tarjeta_evento($ev);
                    }
                } else {
                    echo '<p class="aviso">No hay próximos eventos por el momento.</p>';
                }
                ?>
                    </div>
                </div>
            </div>

            <div class="seccion-final">
                <a href="eventos.php" class="boton boton-borde">Ver todos los eventos</a>
            </div>

        </div>
    </section>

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
                    <a href="eventos.php"><img src="../Recursos/paypal.svg" alt="Pagar con PayPal" class="paypal"></a>
                    <a href="registro.php" class="boton boton-borde boton-completo">Crear cuenta</a>
                </div>
            </div>
        </div>
    </section>

    <?php require_once 'pie.php'; ?>

    <script src="../Estilos/jquery-4.0.0.min.js"></script>
    <script>
        $(function () {
            const $ventana = $('.carrusel-ventana');
            const $pista = $('.carrusel-pista');
            const $controles = $('.carrusel-controles');
            const $anterior = $('.carrusel-anterior');
            const $siguiente = $('.carrusel-siguiente');

            function actualizarControles() {
                const maximo = $ventana[0].scrollWidth - $ventana[0].clientWidth;
                const posicion = $ventana.scrollLeft();

                $controles.prop('hidden', maximo <= 1);
                $anterior.prop('disabled', posicion <= 1);
                $siguiente.prop('disabled', posicion >= maximo - 1);
            }

            function mover(direccion) {
                const paso = $pista.children('.evento').first().outerWidth(true);
                if (paso) {
                    $ventana.stop().animate({
                        scrollLeft: $ventana.scrollLeft() + direccion * paso
                    }, 350, actualizarControles);
                }
            }

            $anterior.on('click', function () {
                mover(-1);
            });
            $siguiente.on('click', function () {
                mover(1);
            });
            $ventana.on('scroll', actualizarControles);
            $(window).on('resize', actualizarControles);
            actualizarControles();
        });
    </script>
</body>
</html>
