<?php
final class CocheFinal {
    public function getColor() {
        echo "Rojo";
    }
}

// Una clase final no se puede heredar. Si se descomenta, da error fatal
// ("Class CocheDeLujo cannot extend final class CocheFinal"):
// class CocheDeLujo extends CocheFinal {
// }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Problema 3</title>
</head>
<body>

<?php include("menu.php"); ?>

<h1>Problema 3</h1>
<p>Impedir que la clase pueda heredarse usando la palabra final.</p>

<?php
$coche = new CocheFinal();
$coche->getColor();
?>

<p>¿CocheFinal es final? <?= (new ReflectionClass('CocheFinal'))->isFinal() ? 'Sí, no se puede heredar.' : 'No.' ?></p>

</body>
</html>
