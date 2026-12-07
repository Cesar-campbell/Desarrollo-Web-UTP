<?php
// index.php - Menú automático de laboratorios (las subcarpetas lo reutilizan con un index.php de una línea)

// Carpeta que se está viendo: la del index.php que se ejecuta (la raíz o una subcarpeta que lo incluye)
$dir = dirname(realpath($_SERVER['SCRIPT_FILENAME']));
$esRaiz = ($dir === __DIR__);
$nombreDir = basename($dir);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title><?= $esRaiz ? 'Mis Archivos de Desarrollo Web' : htmlspecialchars($nombreDir) ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 40px; background-color: #f8f9fa; color: #333; }
        .container { max-width: 600px; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin: 0 auto; }
        h1 { color: #0275d8; border-bottom: 2px solid #e9ecef; padding-bottom: 10px; margin-top: 0; }
        ul { list-style: none; padding: 0; }
        li { margin: 12px 0; border-bottom: 1px solid #f1f3f5; padding-bottom: 8px; }
        a { text-decoration: none; color: #495057; font-size: 16px; font-weight: 500; display: block; }
        .carpeta { filter: grayscale(1); }
        a:hover { color: #0275d8; padding-left: 5px; transition: all 0.2s ease; }
    </style>
</head>
<body>
    <div class="container">
        <h1><?= $esRaiz ? '📋 Laboratorios UTP - Desarrollo Web' : '<span class="carpeta">📁</span> ' . htmlspecialchars($nombreDir) ?></h1>
        <p>Selecciona el archivo que deseas ejecutar:</p>
        <ul>
            <?php
            if (!$esRaiz) {
                echo "<li><a href='../'><span class='carpeta'>📁</span> ..</a></li>";
            }
            // Escanea la carpeta actual para listar los archivos de forma dinámica
            $archivos = scandir($dir);
            foreach ($archivos as $archivo) {
                if ($archivo !== '.' && $archivo !== '..' && $archivo !== 'index.php' && $archivo[0] !== '.') {
                    $esDir  = is_dir($dir . '/' . $archivo);
                    $icono  = $esDir ? "<span class='carpeta'>📁</span>" : '📄';
                    $href   = rawurlencode($archivo) . ($esDir ? '/' : '');
                    echo "<li><a href='$href'>$icono " . htmlspecialchars($archivo) . "</a></li>";
                }
            }
            ?>
        </ul>
    </div>
</body>
</html>
