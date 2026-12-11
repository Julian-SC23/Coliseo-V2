<?php
require_once '../Conexion/conexion.php';
requiere_admin();
$pagina = 'usuarios';

// Generar una clave nueva al presionar el botón
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generar_codigo'])) {
    // Genera un código fácil de leer, ej: COL-A8F92E
    $nuevoCodigo = 'COL-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    
    ejecutar('INSERT INTO codigos_acceso (codigo) VALUES (?)', 's', [$nuevoCodigo]);
    $_SESSION['nuevo_codigo'] = $nuevoCodigo;
    
    header('Location: usuarios.php');
    exit;
}

// Recuperar el código recién generado para mostrarlo en pantalla
$codigoGenerado = $_SESSION['nuevo_codigo'] ?? '';
unset($_SESSION['nuevo_codigo']);

// Obtener todos los códigos generados
$codigos = consulta('SELECT id, codigo, usado, creado FROM codigos_acceso ORDER BY id DESC');

// Obtener todos los usuarios registrados
$usuarios = consulta(
    'SELECT u.id, u.nombre, u.correo, u.telefono, u.rol, u.creado,
            (SELECT COUNT(*) FROM ventas v WHERE v.usuario_id = u.id) AS compras
     FROM usuarios u
     ORDER BY u.id'
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios | Admin Coliseo</title>
    <link rel="stylesheet" href="../Estilos/estilos.css?v=2">
</head>
<body>
    <?php require_once 'encabezado_admin.php'; ?>

    <main class="seccion">
        <div class="contenedor">
            
            <!-- ===== Sección de Claves de Acceso ===== -->
            <h1 class="seccion-titulo">Claves de acceso</h1>
            <p class="seccion-subtitulo">Genera una clave de un solo uso para registrar cuentas administrativas u organizadores.</p>

            <form method="post" action="usuarios.php">
                <button type="submit" name="generar_codigo" class="boton">+ Generar nueva clave</button>
            </form>
            <br>

            <?php if ($codigoGenerado !== ''): ?>
                <p class="aviso">
                    Clave generada: <strong style="font-size: 1.2em; letter-spacing: 1px;"><?= e($codigoGenerado) ?></strong> 
                    (cópiala y pásala; solo sirve una vez).
                </p>
            <?php endif; ?>

            <div class="tabla-scroll">
                <table class="tabla">
                    <tr>
                        <th>ID</th>
                        <th>Clave</th>
                        <th>Estado</th>
                        <th>Fecha de creación</th>
                    </tr>
                    <?php foreach ($codigos as $c): ?>
                    <tr>
                        <td><?= (int)$c['id'] ?></td>
                        <td><strong><?= e($c['codigo']) ?></strong></td>
                        <td><?= $c['usado'] ? 'Usada' : 'Disponible' ?></td>
                        <td><?= e(date('d/m/Y H:i', strtotime($c['creado']))) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$codigos): ?>
                    <tr><td colspan="4">Todavía no has generado claves.</td></tr>
                    <?php endif; ?>
                </table>
            </div>

            <br><br>

            <!-- ===== Sección de Usuarios ===== -->
            <h2 class="seccion-titulo">Usuarios registrados</h2>
            <p class="seccion-subtitulo">Todas las cuentas registradas en el sistema.</p>

            <div class="tabla-scroll">
                <table class="tabla">
                    <tr>
                        <th>ID</th><th>Nombre</th><th>Correo</th><th>Teléfono</th>
                        <th>Tipo de cuenta</th><th>Compras</th><th>Registro</th>
                    </tr>
                    <?php foreach ($usuarios as $u): ?>
                    <tr>
                        <td><?= (int)$u['id'] ?></td>
                        <td><?= e($u['nombre']) ?></td>
                        <td><?= e($u['correo']) ?></td>
                        <td><?= e($u['telefono'] ?: '—') ?></td>
                        <td><?= e(ucfirst($u['rol'])) ?></td>
                        <td><?= (int)$u['compras'] ?></td>
                        <td><?= e(date('d/m/Y', strtotime($u['creado']))) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>
    </main>
</body>
</html>