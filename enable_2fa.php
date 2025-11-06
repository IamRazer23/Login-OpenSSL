<?php
// enable_2fa.php - Versión final (QR en PNG + sin desbordes)
declare(strict_types=1);

ob_start(); // captura por si algún include imprime
session_start();

require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/db.php';

use OTPHP\TOTP;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

// 1) Garantizar identidad del usuario
if (!isset($_SESSION['user_id'])) {
  if (isset($_SESSION['username'])) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$_SESSION['username']]);
    $id = $stmt->fetchColumn();
    if ($id) {
      $_SESSION['user_id'] = (int)$id;
    } else {
      ob_end_clean();
      header('Location: login.php'); exit;
    }
  } else {
    ob_end_clean();
    header('Location: login.php'); exit;
  }
}

$userId = (int)$_SESSION['user_id'];

// 2) Traer usuario y secreto
$stmt = $pdo->prepare("SELECT username, secret_2fa FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();
if (!$user) {
  ob_end_clean();
  die('Usuario no encontrado.');
}

$secret = $user['secret_2fa'];
if (empty($secret)) {
  $totpNew = TOTP::create(); // 30s, 6 dígitos (SHA1 por defecto)
  $secret  = $totpNew->getSecret();
  $up = $pdo->prepare("UPDATE users SET secret_2fa = ? WHERE id = ?");
  $up->execute([$secret, $userId]);
}

// 3) Construir URI otpauth://
$totp = TOTP::create($secret);
$totp->setIssuer('Login-OpenSSL');
$totp->setLabel($user['username']);
$uri = $totp->getProvisioningUri();

// 4) Generar QR como PNG (usa gd)
$options = new QROptions([
  'outputType'   => QRCode::OUTPUT_IMAGE_PNG,
  'eccLevel'     => QRCode::ECC_L,
  'scale'        => 5,
  'addQuietzone' => true,
]);
$pngBinary = (new QRCode($options))->render($uri);
$pngBase64 = base64_encode($pngBinary);

ob_clean();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Habilitar 2FA</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    :root{--card-w: 640px;}
    *{box-sizing:border-box}
    body{font-family:system-ui, -apple-system, Segoe UI, Roboto, Arial, Helvetica, sans-serif;background:#f5f6f8;margin:0;padding:20px}
    .card{max-width:var(--card-w);margin:20px auto;padding:24px;background:#fff;border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,.08)}
    h1{margin:0 0 12px;font-size:24px}
    p{margin:8px 0 12px;color:#333}
    .qr{display:flex;justify-content:center;align-items:center;margin:12px 0 16px}
    .qr img{width:220px;height:220px;display:block}
    .label{font-weight:600;margin-top:6px}
    .secret{
      display:block;margin:6px 0 12px;padding:10px;border:1px solid #e3e6ea;border-radius:8px;background:#fafbfc;
      font:14px/1.35 ui-monospace,SFMono-Regular,Consolas,"Liberation Mono",Menlo,monospace;
      overflow-wrap:anywhere;word-break:break-word;white-space:normal;
    }
    label{display:block;margin-top:10px;margin-bottom:6px;font-weight:500}
    input,button{
      width:100%;padding:12px;border-radius:8px;border:1px solid #d7dbe0;font-size:15px;
    }
    input:focus{outline:none;border-color:#7aa7ff;box-shadow:0 0 0 3px rgba(13,110,253,.15)}
    button{margin-top:10px;background:#0d6efd;color:#fff;border:none;cursor:pointer}
    button:hover{filter:brightness(.95)}
    .note{font-size:13px;color:#666;margin-top:10px}
    a{color:#0d6efd;text-decoration:none}
    a:hover{text-decoration:underline}
  </style>
</head>
<body>
  <div class="card">
    <h1>Habilitar Autenticación de Dos Factores (2FA)</h1>
    <p>Escanea este código QR en Google Authenticator (o similar) y luego ingresa el código de 6 dígitos.</p>

    <div class="qr">
      <img src="data:image/png;base64,<?= htmlspecialchars($pngBase64, ENT_QUOTES, 'UTF-8') ?>" alt="QR 2FA">
    </div>

    <div class="label">Secreto (respaldo):</div>
    <div class="secret"><?= htmlspecialchars($secret, ENT_QUOTES, 'UTF-8') ?></div>

    <form method="post" action="verify_2fa.php">
      <label for="code">Código 2FA:</label>
      <input id="code" type="text" name="code" inputmode="numeric" pattern="\d{6}" maxlength="6" required>
      <button type="submit" name="confirm_setup" value="1">Confirmar y activar</button>
    </form>

    <p class="note">Si los códigos no coinciden, sincroniza la hora de tu PC y del teléfono.</p>
    <p><a href="dashboard.php">Volver</a></p>
  </div>
</body>
</html>
