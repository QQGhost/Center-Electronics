<?php 
require_once 'db.php';
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header("Location: auth.php");
    exit;
}

if (!isset($_SESSION['carrito'])) { $_SESSION['carrito'] = []; }
$mensaje_exito = false; 

//COBRAR
if (isset($_POST['accion']) && $_POST['accion'] == 'cobrar') {
    if (!empty($_SESSION['carrito'])) {
        $con->begin_transaction();
        try {
            $total = 0;
            foreach ($_SESSION['carrito'] as $item) {
                $total += $item['precio'] * $item['cantidad'];
            }
            
            // 1. Insertar Venta
            $stmt = $con->prepare("INSERT INTO ventas (usuario_id, total, fecha) VALUES (?, ?, NOW())");
            $stmt->bind_param("id", $_SESSION['usuario_id'], $total);
            $stmt->execute();
            $id_venta = $con->insert_id;
            $stmt->close();

            // 2. Insertar Detalles
            $stmt_detalle = $con->prepare("INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, precio_unitario) VALUES (?, ?, ?, ?)");
            foreach ($_SESSION['carrito'] as $id_prod => $item) {
                $stmt_detalle->bind_param("iiid", $id_venta, $id_prod, $item['cantidad'], $item['precio']);
                $stmt_detalle->execute();
            }

            $con->commit();
            $_SESSION['carrito'] = [];
            $mensaje_exito = true; 
            $folio_venta = $id_venta;

        } catch (Exception $e) {
            $con->rollback();
            echo "Error: " . $e->getMessage();
        }
    }
}

//AGREGAR AL CARRITO
if (isset($_POST['accion']) && $_POST['accion'] == 'agregar') {
    $id = $_POST['id_producto'];
    $cantidad = (int)$_POST['cantidad'];
    
    global $con;
    $stmt = $con->prepare("SELECT nombre, precio_venta FROM productos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $prod_data = $stmt->get_result()->fetch_assoc();

    if ($prod_data) {
        if (isset($_SESSION['carrito'][$id])) {
            $_SESSION['carrito'][$id]['cantidad'] += $cantidad;
        } else {
            $_SESSION['carrito'][$id] = [
                'nombre' => $prod_data['nombre'],
                'precio' => $prod_data['precio_venta'],
                'cantidad' => $cantidad
            ];
        }
    }
    header("Location: index.php");
    exit;
}

//ELIMINAR Y LIMPIAR 
if (isset($_GET['eliminar'])) {
    unset($_SESSION['carrito'][$_GET['eliminar']]);
    header("Location: index.php");
    exit;
}
if (isset($_GET['limpiar'])) {
    $_SESSION['carrito'] = [];
    header("Location: index.php");
    exit;
}

//TOTALES
$total_venta = 0;
$cantidad_total_items = 0;
foreach ($_SESSION['carrito'] as $item) {
    $total_venta += $item['precio'] * $item['cantidad'];
    $cantidad_total_items += $item['cantidad'];
}

//CONSULTA CATÁLOGO
$result = $con->query("SELECT id, nombre, precio_venta, imagen FROM productos");
$productos_lista = $result->fetch_all(MYSQLI_ASSOC);
//---------------------------------------------------------------------------------------//
?>


<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Center Electronics</title>
    <link rel="stylesheet" href="estilos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <?php if ($mensaje_exito): ?>
    <div class="overlay-exito">
        <div class="modal-exito">
            <div class="icono-check">✔</div>
            <h2>¡Compra Realizada!</h2>
            <p>Folio: <strong>#<?php echo $folio_venta; ?></strong></p>
            <button onclick="cerrarModal()" class="btn-cerrar-modal">Continuar</button>
        </div>
    </div>
    <script>
        function cerrarModal() {
            document.querySelector('.overlay-exito').style.display = 'none';
            window.location.href = 'index.php';
        }
    </script>
    <?php endif; ?>

    <header class="header-principal">
        <div class="marca-header">
            <img src="img/logo.png" alt="Logo" class="logo-img" onerror="this.style.display='none'"> 
            <span>Center Electronics</span>
        </div>
        <div class="redes-sociales">
            <a href="#" class="link-social">Facebook</a>
            <a href="#" class="link-social">Instagram</a>
        </div>
    </header>

    <div class="contenedor-paneles">
        <div class="columna-usuario">
            <img src="img/usuarios/<?php echo htmlspecialchars($_SESSION['usuario_avatar']); ?>" 
                alt="Avatar" 
                class="avatar-usuario"
                onerror="this.src='img/usuarios/default.jpg'"> <div class="info-perfil">
                <h3><?php echo htmlspecialchars($_SESSION['usuario_nombre']); ?></h3>
                <p>@<?php echo htmlspecialchars($_SESSION['usuario_nick']); ?></p>
    </div>
        <div class="menu-usuario">
            <a href="auth.php?modo=salir" style="text-decoration: none;">
                <button class="btn-menu btn-logout">Cerrar Sesión</button>
            </a>
        </div>
    </div>
        <div class="columna-productos">
             <div style="padding-bottom: 10px;">
                 <h2 style="margin:0; color:var(--color-principal)">Catálogo</h2>
             </div>
             <div class="grid-productos">
                <?php foreach ($productos_lista as $prod): ?>
                    <div class="card-producto">
                        <form method="POST" style="height: 100%; display: flex; flex-direction: column; justify-content: space-between;">
                            <input type="hidden" name="accion" value="agregar">
                            <input type="hidden" name="id_producto" value="<?php echo $prod['id']; ?>">
                            <input type="hidden" name="cantidad" value="1">
                            <div class="marco-imagen">
                                <img src="img/productos/<?php echo htmlspecialchars($prod['imagen']); ?>" 
                                     alt="<?php echo htmlspecialchars($prod['nombre']); ?>" 
                                     class="imagen-producto"
                                     onerror="this.src='https://via.placeholder.com/200x200.png?text=Sin+Imagen'">
                            </div>
                            <div style="min-height: 40px; display: flex; align-items: center; justify-content: center; text-align:center;">
                                <strong><?php echo htmlspecialchars($prod['nombre']); ?></strong>
                            </div>
                            <span class="precio">$<?php echo number_format($prod['precio_venta'], 2); ?></span>
                            <button type="submit" class="btn-add">+ Agregar</button>
                        </form>
                    </div>
                <?php endforeach; ?>
             </div>
        </div>
        <div class="columna-ticket">
            <div class="ticket-header">
                <h3 style="margin:0">Ticket</h3>
                <small><?php echo date('d/m/Y'); ?> | <?php echo $cantidad_total_items; ?> Arts.</small>
            </div>
            <div class="ticket-body">
                <?php if (empty($_SESSION['carrito'])): ?>
                    <div style="text-align:center; margin-top:50px; color:#aaa;">
                        <p>Carrito Vacío</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Cantidad</th>
                                <th>Producto</th>
                                <th style="text-align:right">Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($_SESSION['carrito'] as $id => $item): ?>
                            <tr>
                                <td><?php echo $item['cantidad']; ?></td>
                                <td><?php echo substr($item['nombre'], 0, 10) . '...'; ?></td>
                                <td style="text-align:right">$<?php echo number_format($item['precio'] * $item['cantidad'], 2); ?></td>
                                <td style="text-align:right"><a href="?eliminar=<?php echo $id; ?>" class="btn-danger">x</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
            <div class="ticket-footer">
                <div class="total-row">
                    <span>Total:</span>
                    <span>$<?php echo number_format($total_venta, 2); ?></span>
                </div>
                <form method="POST">
                    <input type="hidden" name="accion" value="cobrar">
                    <?php if (empty($_SESSION['carrito'])): ?>
                        <button type="button" class="btn-pagar" style="background:#ccc; cursor:not-allowed;" disabled>Cobrar</button>
                    <?php else: ?>
                        <button type="submit" class="btn-pagar" onclick="return confirm('¿Cobrar?')">Cobrar</button>
                    <?php endif; ?>
                </form>
                <a href="?limpiar=true" class="btn-limpiar">Cancelar</a>
            </div>
        </div>

    </div>
</body>
</html>