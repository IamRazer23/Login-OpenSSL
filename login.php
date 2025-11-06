<?php
session_start(); 
require 'db.php'; 

// Recibir los datos del formulario
$username = $_POST['username']; 
$password = $_POST['password']; 

// Preparar la consulta para obtener el usuario
$stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?"); 
$stmt->execute([$username]); 
$user = $stmt->fetch(); 

$status = 'fail'; // Estado inicial del login

// Verificar si el usuario existe y si la contraseña coincide
if ($user && password_verify($password, $user['password'])) { 
    // Si la contraseña es correcta, iniciar sesión
    $_SESSION['user'] = $username; 
    $status = 'success'; 
    // Redirigir al dashboard
    header("Location: dashboard.php");
    exit();
} else { 
    // Si la contraseña es incorrecta
    echo "Usuario o contraseña incorrectos."; 
}

// Registrar el intento en la auditoría (login_audit)
$audit = $pdo->prepare("INSERT INTO login_audit (username, status) VALUES (?, ?)"); 
$audit->execute([$username, $status]); 
?>
