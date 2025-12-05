<?php
session_start();
require_once 'db.php';

$mensaje = "";
$modo = isset($_GET['modo']) ? $_GET['modo'] : 'login';
// SALIR
if ($modo == 'salir') {
    session_destroy();
    header("Location: auth.php");
    exit;
}

// SI YA ESTÁ LOGUEADO
if (isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    //REGISTRO
    if (isset($_POST['accion']) && $_POST['accion'] == 'registrarse') {
        $nick = $_POST['nickname'];
        $nom  = $_POST['nombre'];
        $mail = $_POST['correo'];
        $pass = $_POST['password']; 
        
        //IMAGEN AVATAR
        $avatar = 'default.jpg';
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
            $archivo = $_FILES['avatar'];
            $extension = pathinfo($archivo['name'], PATHINFO_EXTENSION);
            $permitidos = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array(strtolower($extension), $permitidos)) {
                // Generar nombre único
                $nombre_final = $nick . '_' . uniqid() . '.' . $extension;  
                // Mover a la carpeta
                if (move_uploaded_file($archivo['tmp_name'], 'img/usuarios/' . $nombre_final)) {
                    $avatar = $nombre_final;
                }
            }
        }

        // Verificar duplicados
        $check = $con->query("SELECT id FROM usuarios WHERE nickname = '$nick'");
        if ($check->num_rows > 0) {
            $mensaje = "Error: El nickname '$nick' ya está en uso.";
        } else {
            $stmt = $con->prepare("INSERT INTO usuarios (nickname, nombre, correo, password, avatar) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $nick, $nom, $mail, $pass, $avatar);
            if ($stmt->execute()) {
                $mensaje = "<span style='color:var(--color-exito); font-weight:bold;'>¡Registro exitoso!</span>";
                $modo = 'login'; 
            } else {
                $mensaje = "Error en base de datos.";
            }
        }
    }

    // LOGIN (RECUPERAR AVATAR)
    if (isset($_POST['accion']) && $_POST['accion'] == 'ingresar') {
        $nick = $_POST['nickname'];
        $pass = $_POST['password'];
        $stmt = $con->prepare("SELECT * FROM usuarios WHERE nickname = ?");
        $stmt->bind_param("s", $nick);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($user = $res->fetch_assoc()) {
            if ($pass === $user['password']) {
                $_SESSION['usuario_id'] = $user['id'];
                $_SESSION['usuario_nombre'] = $user['nombre'];
                $_SESSION['usuario_nick'] = $user['nickname'];
                //GUARDAR AVATAR EN SESIÓN
                $_SESSION['usuario_avatar'] = $user['avatar']; 
                header("Location: index.php");
                exit;
            } else {
                $mensaje = "Contraseña incorrecta.";
            }
        } else {
            $mensaje = "Usuario no encontrado.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acceso - Center Electronics</title>
    <link rel="stylesheet" href="estilos.css">
    <style>
        body { 
            display: flex; align-items: center; justify-content: center; 
            background: linear-gradient(135deg, var(--color-principal) 0%, var(--color-secundario) 100%);
            height: 100vh; margin: 0;
        }
        .auth-box { 
            background: white; padding: 40px; border-radius: 12px; 
            width: 90%; max-width: 400px; text-align: center; 
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
        .auth-box h2 { color: var(--color-principal); margin-bottom: 20px; }
        input { 
            width: 100%; padding: 12px; margin: 8px 0; 
            border: 2px solid #eee; border-radius: 8px; box-sizing: border-box; 
        }
        .btn-auth { 
            background-color: var(--color-principal); color: white; width: 100%; 
            padding: 12px; border: none; border-radius: 8px; cursor: pointer; 
            font-size: 1.1em; margin-top: 15px; font-weight: bold;
        }
        .btn-auth:hover { background-color: var(--color-secundario); }
        .toggle-link { color: var(--color-secundario); text-decoration: none; font-weight: bold; }
        .alerta { color: #e74c3c; background-color: #fdeaea; padding: 10px; border-radius: 5px; margin-bottom: 15px; display:block;}
        input[type="file"] { border: none; background: #f9f9f9; padding: 10px; font-size: 0.9em; }
    </style>
</head>
<body>
    <div class="auth-box">
        <img src="img/logo.png" alt="Center Electronics" style="height: 70px; margin-bottom:10px;" onerror="this.style.display='none'">
        
        <?php if($mensaje): ?><div class="alerta"><?php echo $mensaje; ?></div><?php endif; ?>

        <?php if ($modo == 'registro'): ?>
            <h2>Crear Cuenta</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="accion" value="registrarse">
                <input type="text" name="nickname" placeholder="Nickname" required>
                <input type="text" name="nombre" placeholder="Nombre Completo" required>
                <input type="email" name="correo" placeholder="Correo" required>
                <input type="password" name="password" placeholder="Contraseña" required>
                <label style="display:block; text-align:left; color:#666; font-size:0.9em; margin-top:10px;">Subir Avatar (Opcional):</label>
                <input type="file" name="avatar" accept="image/*">
                <button type="submit" class="btn-auth">Registrarse</button>
            </form>
            <p style="margin-top: 20px; color: #666;">
                ¿Ya tienes cuenta? <a href="?modo=login" class="toggle-link">Inicia Sesión</a>
            </p>
        <?php else: ?>
            <h2>Bienvenido</h2>
            <form method="POST">
                <input type="hidden" name="accion" value="ingresar">
                <input type="text" name="nickname" placeholder="Usuario" required>
                <input type="password" name="password" placeholder="Contraseña" required>
                <button type="submit" class="btn-auth">Ingresar</button>
            </form>
            <p style="margin-top: 20px; color: #666;">
                ¿Nuevo empleado? <a href="?modo=registro" class="toggle-link">Regístrate</a>
            </p>
        <?php endif; ?>
    </div>
</body>
</html>