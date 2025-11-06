<?php
session_start();

// Verificar si el usuario está loggeado
if (!isset($_SESSION['user'])) {
    // Si no está loggeado, redirigir al login
    header("Location: login.html");
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link rel="stylesheet" href="login.css">
</head>
<body>
    <div class="container">
        <h2>Bienvenido, <?php echo $_SESSION['user']; ?>!</h2>
        <p>¡Has iniciado sesión correctamente!</p>
        
        <!-- Botón de logout -->
        <form action="logout.php" method="POST">
            <button type="submit">Cerrar sesión</button>
        </form>
    </div>
</body>
</html>
