<?php
declare(strict_types=1);

// 1. JSON & CORS Headers
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: http://localhost:5173');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// 2. Handle CORS Preflight Request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/db.php';

$method = $_SERVER['REQUEST_METHOD'];

/**
 * Send a JSON response with an HTTP status code and exit.
 */
function sendJson(int $statusCode, array $payload): void
{
    http_response_code($statusCode);
    echo json_encode($payload);
    exit;
}

/**
 * Parse JSON request body into an associative array.
 */
function getJsonBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        sendJson(400, ['error' => 'Invalid JSON payload.']);
    }

    return $decoded;
}

/**
 * Validate product fields for POST and PUT.
 */
function validateProductInput(array $data): array
{
    $productName = isset($data['product_name']) ? trim((string) $data['product_name']) : '';
    $category    = isset($data['category']) ? trim((string) $data['category']) : '';

    if ($productName === '') {
        sendJson(400, ['error' => 'Product name is required.']);
    }
    if ($category === '') {
        sendJson(400, ['error' => 'Category is required.']);
    }
    if (!isset($data['quantity']) || !is_numeric($data['quantity']) || (int) $data['quantity'] < 0) {
        sendJson(400, ['error' => 'Quantity must be a non-negative integer.']);
    }
    if (!isset($data['unit_price']) || !is_numeric($data['unit_price']) || (float) $data['unit_price'] < 0) {
        sendJson(400, ['error' => 'Unit price must be a non-negative number.']);
    }

    return [
        'product_name' => $productName,
        'category'     => $category,
        'quantity'     => (int) $data['quantity'],
        'unit_price'   => round((float) $data['unit_price'], 2),
    ];
}

switch ($method) {
    case 'GET':
        $stmt = $pdo->query('SELECT id, product_name, category, quantity, unit_price, created_at FROM inventory ORDER BY id DESC');
        $items = $stmt->fetchAll();
        sendJson(200, ['data' => $items]);
        break;

    case 'POST':
        $body = getJsonBody();
        $validated = validateProductInput($body);

        $stmt = $pdo->prepare(
            'INSERT INTO inventory (product_name, category, quantity, unit_price) VALUES (:product_name, :category, :quantity, :unit_price)'
        );
        $stmt->execute([
            ':product_name' => $validated['product_name'],
            ':category'     => $validated['category'],
            ':quantity'     => $validated['quantity'],
            ':unit_price'   => $validated['unit_price'],
        ]);

        $newId = (int) $pdo->lastInsertId();
        $fetchStmt = $pdo->prepare('SELECT id, product_name, category, quantity, unit_price, created_at FROM inventory WHERE id = :id');
        $fetchStmt->execute([':id' => $newId]);
        $created = $fetchStmt->fetch();

        sendJson(201, [
            'message' => 'Product added successfully.',
            'data'    => $created,
        ]);
        break;

    case 'PUT':
        $body = getJsonBody();
        $id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($body['id']) ? (int) $body['id'] : 0);

        if ($id <= 0) {
            sendJson(400, ['error' => 'A valid product ID is required for updating.']);
        }

        $validated = validateProductInput($body);

        $stmt = $pdo->prepare(
            'UPDATE inventory
             SET product_name = :product_name,
                 category = :category,
                 quantity = :quantity,
                 unit_price = :unit_price
             WHERE id = :id'
        );
        $stmt->execute([
            ':product_name' => $validated['product_name'],
            ':category'     => $validated['category'],
            ':quantity'     => $validated['quantity'],
            ':unit_price'   => $validated['unit_price'],
            ':id'           => $id,
        ]);

        if ($stmt->rowCount() === 0) {
            // Check if record exists (rowCount can be 0 if values were unchanged)
            $checkStmt = $pdo->prepare('SELECT id FROM inventory WHERE id = :id');
            $checkStmt->execute([':id' => $id]);
            if (!$checkStmt->fetch()) {
                sendJson(404, ['error' => 'Product not found.']);
            }
        }

        $fetchStmt = $pdo->prepare('SELECT id, product_name, category, quantity, unit_price, created_at FROM inventory WHERE id = :id');
        $fetchStmt->execute([':id' => $id]);
        $updated = $fetchStmt->fetch();

        sendJson(200, [
            'message' => 'Product updated successfully.',
            'data'    => $updated,
        ]);
        break;

    case 'DELETE':
        $body = getJsonBody();
        $id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($body['id']) ? (int) $body['id'] : 0);

        if ($id <= 0) {
            sendJson(400, ['error' => 'A valid product ID is required for deletion.']);
        }

        $stmt = $pdo->prepare('DELETE FROM inventory WHERE id = :id');
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() === 0) {
            sendJson(404, ['error' => 'Product not found.']);
        }

        sendJson(200, [
            'message' => 'Product deleted successfully.',
            'id'      => $id,
        ]);
        break;

    default:
        sendJson(405, ['error' => "Method $method is not allowed."]);
        break;
}
