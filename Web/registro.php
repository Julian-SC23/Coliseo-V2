<?php
// Conectamos con la base de datos y cargamos las funciones de ayuda
require_once '../Conexion/conexion.php';
$pagina = '';

// Variable para guardar mensajes de error si algo sale mal al registrarse
$error = '';

// Revisamos si el usuario ya presionó el botón de "Crear cuenta" (envío por POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recibimos y limpiamos los datos básicos que escribió el usuario
    $tipo     = $_POST['tipo'] ?? 'asistente';
    $nombre   = trim($_POST['nombre'] ?? '');
    $correo   = trim($_POST['correo'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $clave    = $_POST['clave'] ?? '';
    $clave2   = $_POST['clave2'] ?? '';
    $codigo   = trim($_POST['codigo'] ?? '');

    // Por seguridad, si alguien intenta mandar un rol raro, lo dejamos como asistente
    if (!in_array($tipo, ['asistente', 'administrador'])) {
        $tipo = 'asistente';
    }

    // Validamos paso por paso que todo esté correcto antes de guardar en la base de datos
    if ($nombre === '' || $correo === '') {
        $error = 'Llena todos los campos obligatorios.';
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo no es válido.';
    } elseif (strlen($clave) < 8) {
        $error = 'La contraseña debe tener mínimo 8 caracteres.';
    } elseif ($clave !== $clave2) {
        $error = 'Las contraseñas no coinciden.';
    } elseif (consulta('SELECT id FROM usuarios WHERE correo = ?', 's', [$correo])) {
        $error = 'Ese correo ya está registrado.';
    } else {
        $idCodigoUsado = null;

        // Si eligió ser administrador, revisamos que la clave exista en la tabla y esté disponible (usado = 0)
        if ($tipo === 'administrador') {
            $registroCodigo = consulta('SELECT id FROM codigos_acceso WHERE codigo = ? AND usado = 0', 's', [$codigo]);
            
            if (!$registroCodigo) {
                $error = 'La clave de autorización no es válida o ya fue utilizada.';
            } else {
                // Guardamos el ID de la clave para marcarla como usada después de crear la cuenta
                $idCodigoUsado = $registroCodigo[0]['id'];
            }
        }

        // Si no hubo ningún error hasta aquí, procedemos a guardar el usuario
        if ($error === '') {
            // Armamos los datos extra dependiendo de si es cliente o trabajador del Coliseo
            if ($tipo === 'asistente') {
                $extra = [
                    'institucion' => $_POST['institucion'] ?? '',
                    'asistencia'  => $_POST['asistencia'] ?? '',
                    'ciudad'      => $_POST['ciudad'] ?? '',
                ];
            } else {
                $extra = [
                    'empleado' => $_POST['empleado'] ?? '',
                    'area'     => $_POST['area'] ?? '',
                ];
            }

            // Encriptamos la contraseña para que nunca se guarde en texto normal
            $hash = password_hash($clave, PASSWORD_DEFAULT);

            // Insertamos la nueva cuenta en la tabla usuarios
            ejecutar(
                'INSERT INTO usuarios (nombre, correo, telefono, clave, rol, datos_extra) VALUES (?, ?, ?, ?, ?, ?)',
                'ssssss',
                [$nombre, $correo, $telefono, $hash, $tipo, json_encode($extra, JSON_UNESCAPED_UNICODE)]
            );

            // Guardamos el ID del usuario que se acaba de crear
            $nuevoUsuarioId = $db->insert_id;

            // Si se registró como administrador, quemamos la clave para que nadie más la pueda volver a usar
            if ($idCodigoUsado !== null) {
                ejecutar('UPDATE codigos_acceso SET usado = 1 WHERE id = ?', 'i', [$idCodigoUsado]);
            }

            // Iniciamos su sesión automáticamente y lo mandamos a la página principal
            session_regenerate_id(true);
            $_SESSION['usuario_id'] = $nuevoUsuarioId;
            $_SESSION['nombre']     = $nombre;
            $_SESSION['rol']        = $tipo;

            header('Location: index.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta | Coliseo Centenario</title>
    <link rel="stylesheet" href="../Estilos/estilos.css">
</head>
<body>
    <!-- Barra de navegación superior -->
    <?php require_once 'encabezado.php'; ?>

    <main class="contenedor pagina-centrada">

        <!-- Formulario principal de registro; antes de enviarse ejecuta la función validar() de JavaScript -->
        <form class="formulario formulario-ancho" action="registro.php" method="post" onsubmit="return validar()">
            <h1 class="formulario-titulo">Crear cuenta</h1>
            <p class="formulario-subtitulo">Elige el tipo de cuenta que necesitas y llena tus datos.</p>

            <!-- Aquí se muestran los errores que detecta PHP (ej. correo repetido o clave ya usada) -->
            <?php if ($error !== ''): ?>
                <p class="aviso"><?= e($error) ?></p>
            <?php endif; ?>

            <!-- Aquí se muestran los errores rápidos que detecta JavaScript antes de enviar -->
            <p class="aviso" id="mensaje" style="display:none;"></p>

            <!-- Botones ocultos que controlan con CSS qué formulario extra se muestra en pantalla -->
            <input class="tipo-radio" type="radio" id="tipo-asistente" name="tipo" value="asistente" checked>
            <input class="tipo-radio" type="radio" id="tipo-administrador" name="tipo" value="administrador">

            <!-- Tarjetas visuales para elegir entre Asistente o Administrador -->
            <div class="tipos-cuenta">
                <label class="tipo-tarjeta" for="tipo-asistente">
                    <strong>Asistente</strong>
                    <span>Compra boletos y guárdalos</span>
                </label>
                <label class="tipo-tarjeta" for="tipo-administrador">
                    <strong>Administrador</strong>
                    <span>Personal del Coliseo</span>
                </label>
            </div>

            <!-- Campos que piden información básica para cualquier tipo de cuenta -->
            <div class="campo">
                <label class="campo-etiqueta" for="nombre">Nombre completo</label>
                <input class="campo-entrada" type="text" id="nombre" name="nombre"
                placeholder="Nombre como en INE" autocomplete="name">
            </div>

            <div class="campo">
                <label class="campo-etiqueta" for="correo">Correo electrónico</label>
                <input class="campo-entrada" type="text" id="correo" name="correo"
                placeholder="tucorreo@ejemplo.com" autocomplete="email">
            </div>

            <div class="campo">
                <label class="campo-etiqueta" for="telefono">
                Teléfono <span class="campo-opcional">(opcional)</span>
                </label>
                <input class="campo-entrada" type="tel" id="telefono" name="telefono"
                placeholder="87 00 00 00 00" autocomplete="tel">
            </div>

            <!-- Bloque de campos que solo aparece si el usuario eligió "Asistente" -->
            <div class="extra extra-asistente">
                <h2 class="extra-titulo">Datos de asistente</h2>
                <div class="campo">
                    <label class="campo-etiqueta" for="institucion">Institución o empresa <span class="campo-opcional">(opcional)</span></label>
                    <input class="campo-entrada" type="text" id="institucion" name="institucion" placeholder="Instituto Tecnológico de la Laguna">
                </div>
                <div class="campo">
                    <label class="campo-etiqueta" for="asistencia">Tipo de asistencia</label>
                    <select class="campo-entrada" id="asistencia" name="asistencia">
                        <option value="">Selecciona una opción</option>
                        <option value="Presencial">Presencial</option>
                        <option value="Virtual">Virtual (transmisión en línea)</option>
                    </select>
                </div>
                <div class="campo">
                    <label class="campo-etiqueta" for="ciudad">Ciudad</label>
                    <input class="campo-entrada" type="text" id="ciudad" name="ciudad" placeholder="Torreón, Coahuila">
                </div>
            </div>

            <!-- Bloque de campos que solo aparece si el usuario eligió "Administrador" -->
            <div class="extra extra-administrador">
                <h2 class="extra-titulo">Datos de administrador</h2>
                <div class="campo">
                    <label class="campo-etiqueta" for="empleado">Número de empleado</label>
                    <input class="campo-entrada" type="text" id="empleado" name="empleado" placeholder="Ej. 00123">
                </div>
                <div class="campo">
                    <label class="campo-etiqueta" for="area-admin">Área</label>
                    <select class="campo-entrada" id="area-admin" name="area">
                        <option value="">Selecciona una opción</option>
                        <option value="Taquillas">Taquillas</option>
                        <option value="Operaciones">Operaciones</option>
                        <option value="Sistemas">Sistemas</option>
                        <option value="Dirección">Dirección</option>
                    </select>
                </div>
                <div class="campo">
                    <label class="campo-etiqueta" for="codigo">Código de autorización</label>
                    <input class="campo-entrada" type="text" id="codigo" name="codigo" placeholder="Ej. COL-A8F92E" autocomplete="off">
                </div>
            </div>

            <!-- Campos para crear y confirmar la contraseña -->
            <div class="campo">
                <label class="campo-etiqueta" for="clave">Contraseña</label>
                <input class="campo-entrada" type="password" id="clave" name="clave"
                placeholder="Mínimo 8 caracteres" autocomplete="new-password">
            </div>

            <div class="campo">
                <label class="campo-etiqueta" for="clave2">Confirmar contraseña</label>
                <input class="campo-entrada" type="password" id="clave2" name="clave2"
                placeholder="Repite tu contraseña" autocomplete="new-password">
            </div>

            <!-- Casilla obligatoria de términos y condiciones -->
            <label class="formulario-terminos">
                <input class="formulario-casilla" type="checkbox" id="terminos" name="terminos">
                <span>Acepto los <a href="#" class="formulario-enlace">términos y condiciones</a> y el aviso de privacidad.</span>
            </label>

            <button type="submit" class="boton boton-completo">Crear cuenta</button>

            <p class="formulario-pie">¿Ya tienes cuenta?
                <a href="Iniciar.php" class="formulario-enlace">Iniciar sesión</a>
            </p>
        </form>

    </main>

    <!-- Pie de página -->
    <?php require_once 'pie.php'; ?>

    <script>
        // Función auxiliar para mostrar el cuadro rojo de aviso y subir la pantalla hasta él
        function mostrarError(texto) {
            var mensaje = document.getElementById("mensaje");
            mensaje.style.display = "block";
            mensaje.innerHTML = texto;
            mensaje.scrollIntoView({ behavior: "smooth", block: "center" });
        }

        // Revisa todos los campos en el navegador antes de mandar los datos al servidor
        function validar() {
            var esAsistente = document.getElementById("tipo-asistente").checked;
            var nombre = document.getElementById("nombre").value.trim();
            var correo = document.getElementById("correo").value.trim();
            var telefono = document.getElementById("telefono").value.trim();
            var clave = document.getElementById("clave").value;
            var clave2 = document.getElementById("clave2").value;
            var terminos = document.getElementById("terminos").checked;

            // 1. Validar que el nombre no esté vacío y solo tenga letras
            var regexLetras = /^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+$/;
            if (nombre == "" || !regexLetras.test(nombre)) {
                mostrarError("Error, escribe tu nombre completo usando solo letras.");
                return false;
            }

            // 2. Validar que el correo tenga formato correcto (algo@dominio.com)
            var regexCorreo = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!regexCorreo.test(correo)) {
                mostrarError("Error, escribe un correo electrónico válido.");
                return false;
            }

            // 3. Validar teléfono (es opcional, pero si escriben algo deben ser de 10 a 15 números)
            var regexTelefono = /^[0-9\s]{10,15}$/;
            if (telefono != "" && !regexTelefono.test(telefono)) {
                mostrarError("Error, el teléfono debe tener entre 10 y 15 números.");
                return false;
            }

            // 4. Validar los campos extra según la tarjeta que seleccionó arriba
            if (esAsistente) {
                var asistencia = document.getElementById("asistencia").value;
                var ciudad = document.getElementById("ciudad").value.trim();
                var regexCiudad = /^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s,]+$/;

                if (asistencia == "") {
                    mostrarError("Error, selecciona el tipo de asistencia.");
                    return false;
                }
                if (ciudad == "" || !regexCiudad.test(ciudad)) {
                    mostrarError("Error, escribe tu ciudad usando solo letras.");
                    return false;
                }
            } else {
                var empleado = document.getElementById("empleado").value.trim();
                var area = document.getElementById("area-admin").value;
                var codigo = document.getElementById("codigo").value.trim();
                var regexEmpleado = /^[0-9]{3,10}$/;

                if (!regexEmpleado.test(empleado)) {
                    mostrarError("Error, el número de empleado debe tener entre 3 y 10 números.");
                    return false;
                }
                if (area == "") {
                    mostrarError("Error, selecciona el área del administrador.");
                    return false;
                }
                if (codigo == "") {
                    mostrarError("Error, escribe el código de autorización del Coliseo.");
                    return false;
                }
            }

            // 5. Validar que la contraseña tenga al menos 8 caracteres y no lleve espacios
            if (clave.length < 8 || clave.indexOf(" ") != -1) {
                mostrarError("Error, la contraseña debe tener mínimo 8 caracteres y sin espacios.");
                return false;
            }

            // 6. Validar que ambas contraseñas sean idénticas
            if (clave !== clave2) {
                mostrarError("Error, las contraseñas no coinciden.");
                return false;
            }

            // 7. Validar que haya marcado la casilla de términos
            if (!terminos) {
                mostrarError("Error, debes aceptar los términos y condiciones.");
                return false;
            }

            // Si todo pasó bien, deja que el formulario se envíe a PHP
            return true;
        }
    </script>
</body>
</html>