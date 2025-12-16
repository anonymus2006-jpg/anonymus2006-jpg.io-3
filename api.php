<?php
header('Content-Type: application/json');

// Cargar configuración de conexión si existe
$configPath = __DIR__ . DIRECTORY_SEPARATOR . 'config_db.json';
$defaultServer = "bernardino\\MSSQLSERVER01";
$defaultDatabase = 'PolleriaDB';

$serverName = $defaultServer;
$database = $defaultDatabase;
$integrated = true; // por defecto usar Integrated Security
$dbUser = null;
$dbPass = null;

if (file_exists($configPath)) {
    $cfg = json_decode(file_get_contents($configPath), true);
    if (is_array($cfg)) {
        if (!empty($cfg['server'])) $serverName = $cfg['server'];
        if (!empty($cfg['database'])) $database = $cfg['database'];
        if (isset($cfg['integratedSecurity'])) $integrated = (bool)$cfg['integratedSecurity'];
        if (!empty($cfg['username'])) $dbUser = $cfg['username'];
        if (!empty($cfg['password'])) $dbPass = $cfg['password'];
    }
}

try {
    if ($integrated) {
        $dsn = "sqlsrv:Server=$serverName;Database=$database;Integrated Security=SSPI";
        $db = new PDO($dsn);
    } else {
        $dsn = "sqlsrv:Server=$serverName;Database=$database";
        $db = new PDO($dsn, $dbUser, $dbPass);
    }
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $method = $_SERVER['REQUEST_METHOD'];
    $recurso = isset($_GET['recurso']) ? $_GET['recurso'] : 'inventario';

    switch ($recurso) {
        case 'inventario':
            // Soporta: GET (listar), POST (agregar), DELETE (borrar), accion=decrement (POST)
            if ($method === 'GET') {
                $stmt = $db->query("SELECT * FROM inventario");
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
                exit;
            }

            if ($method === 'POST' && isset($_GET['accion']) && $_GET['accion'] === 'decrement') {
                $data = json_decode(file_get_contents('php://input'), true);
                $nombre = isset($data['nombre']) ? $data['nombre'] : null;
                $cantidad = isset($data['cantidad']) ? intval($data['cantidad']) : 0;
                if (!$nombre || $cantidad <= 0) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Parámetros inválidos']);
                    exit;
                }

                // Intentar decrementar solo si hay stock suficiente
                $stmt = $db->prepare("UPDATE inventario SET cantidad = cantidad - :cantidad WHERE LOWER(nombre) = LOWER(:nombre) AND cantidad >= :cantidad");
                $stmt->bindParam(':cantidad', $cantidad, PDO::PARAM_INT);
                $stmt->bindParam(':nombre', $nombre);
                $stmt->execute();
                if ($stmt->rowCount() > 0) {
                    echo json_encode(['mensaje' => 'Stock decrementado', 'nombre' => $nombre, 'cantidad' => $cantidad]);
                } else {
                    http_response_code(409);
                    echo json_encode(['error' => 'Stock insuficiente o producto no encontrado', 'nombre' => $nombre]);
                }
                exit;
            }

            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $stmt = $db->prepare("INSERT INTO inventario (nombre, precio, cantidad) VALUES (:nombre, :precio, :cantidad)");
                $stmt->bindParam(':nombre', $data['nombre']);
                $stmt->bindParam(':precio', $data['precio']);
                $stmt->bindParam(':cantidad', $data['cantidad']);
                $stmt->execute();
                echo json_encode(['mensaje' => 'Producto agregado con éxito']);
                exit;
            }

            if ($method === 'DELETE') {
                $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
                $stmt = $db->prepare("DELETE FROM inventario WHERE id = :id");
                $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                $stmt->execute();
                echo json_encode(['mensaje' => 'Producto eliminado con éxito']);
                exit;
            }

            http_response_code(405);
            echo json_encode(['error' => 'Método no permitido en inventario']);
            exit;

        case 'ventas':
            if ($method === 'GET') {
                $stmt = $db->query("SELECT * FROM ventas ORDER BY fecha DESC");
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
                exit;
            }

            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                if (!isset($data['productos']) || !is_array($data['productos'])) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Formato de venta inválido']);
                    exit;
                }

                try {
                    $db->beginTransaction();

                    $productosJson = json_encode($data['productos'], JSON_UNESCAPED_UNICODE);
                    $stmt = $db->prepare("INSERT INTO ventas (numero, cliente, ruc, productos, total, metodoPago, fecha) VALUES (:numero, :cliente, :ruc, :productos, :total, :metodoPago, GETDATE())");
                    $stmt->bindParam(':numero', $data['numero']);
                    $stmt->bindParam(':cliente', $data['cliente']);
                    $stmt->bindParam(':ruc', $data['ruc']);
                    $stmt->bindParam(':productos', $productosJson);
                    $stmt->bindParam(':total', $data['total']);
                    $stmt->bindParam(':metodoPago', $data['metodoPago']);
                    $stmt->execute();

                    // Por cada producto, decrementar stock si hay suficiente
                    foreach ($data['productos'] as $prod) {
                        $nombre = $prod['nombre'];
                        $cantidad = intval($prod['cantidad']);
                        $upd = $db->prepare("UPDATE inventario SET cantidad = cantidad - :cantidad WHERE LOWER(nombre) = LOWER(:nombre) AND cantidad >= :cantidad");
                        $upd->bindParam(':cantidad', $cantidad, PDO::PARAM_INT);
                        $upd->bindParam(':nombre', $nombre);
                        $upd->execute();
                        if ($upd->rowCount() === 0) {
                            // Stock insuficiente para este producto -> rollback
                            $db->rollBack();
                            http_response_code(409);
                            echo json_encode(['error' => 'Stock insuficiente para ' . $nombre]);
                            exit;
                        }
                    }

                    $db->commit();
                    echo json_encode(['mensaje' => 'Venta registrada y stock actualizado']);
                    exit;
                } catch (Exception $e) {
                    if ($db->inTransaction()) $db->rollBack();
                    http_response_code(500);
                    echo json_encode(['error' => $e->getMessage()]);
                    exit;
                }
            }

            http_response_code(405);
            echo json_encode(['error' => 'Método no permitido en ventas']);
            exit;

        case 'historial':
            if ($method === 'GET') {
                $stmt = $db->query("SELECT * FROM historial ORDER BY fecha DESC");
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
                exit;
            }
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $stmt = $db->prepare("INSERT INTO historial (descripcion, tipo, fecha) VALUES (:descripcion, :tipo, GETDATE())");
                $stmt->bindParam(':descripcion', $data['descripcion']);
                $stmt->bindParam(':tipo', $data['tipo']);
                $stmt->execute();
                echo json_encode(['mensaje' => 'Historial actualizado']);
                exit;
            }
            http_response_code(405);
            echo json_encode(['error' => 'Método no permitido en historial']);
            exit;

        case 'facturas':
            if ($method === 'GET') {
                $stmt = $db->query("SELECT * FROM facturas ORDER BY fecha DESC");
                echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
                exit;
            }
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $stmt = $db->prepare("INSERT INTO facturas (numero, fecha, total) VALUES (:numero, GETDATE(), :total)");
                $stmt->bindParam(':numero', $data['numero']);
                $stmt->bindParam(':total', $data['total']);
                $stmt->execute();
                echo json_encode(['mensaje' => 'Factura registrada']);
                exit;
            }
            http_response_code(405);
            echo json_encode(['error' => 'Método no permitido en facturas']);
            exit;

        default:
            http_response_code(404);
            echo json_encode(['error' => 'Recurso no encontrado']);
            exit;
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
    exit;
}

?>