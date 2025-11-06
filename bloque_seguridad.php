session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.html");
    exit;
}
?>
<h2>Hola, <?php echo $_SESSION['user']; ?>. Has iniciado sesión correctamente.</h2>
<a href="logout.php">Cerrar sesión</a>
