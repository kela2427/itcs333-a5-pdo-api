<?php
declare(strict_types=1);

/**
 * ITCS333 A5 starter — implement the products CRUD API per README contract.
 * Use db() from src/db.php and PREPARED STATEMENTS for all queries.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

// TODO: implement GET (list + ?id=), POST, PUT ?id=, DELETE ?id=
// Return the correct HTTP status codes and JSON per the contract.

function out(int $code, $data): void {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function row(PDO $pdo, int $id) {
    $s = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $s->execute([$id]);
    $r = $s->fetch();
    if (!$r) return null;
    $r['id'] = (int)$r['id'];
    $r['price'] = (float)$r['price'];
    $r['stock'] = (int)$r['stock'];
    return $r;
}
$id = null;
if (isset($_GET['id'])) {
    $id = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) out(404, ['error' => 'not found']);
}$err = [];
if ($method === 'POST' || $method === 'PUT') {
    $in = json_decode(file_get_contents('php://input'), true);
    if (!is_array($in)) $in = [];

    $name  = $in['name']  ?? null;
    $price = $in['price'] ?? null;
    $stock = $in['stock'] ?? 0;

    if (!is_string($name) || mb_strlen(trim($name)) < 1 || mb_strlen(trim($name)) > 100)
        $err['name'] = 'required, 1-100 chars';
    if (!(is_int($price) || is_float($price)) || $price < 0)
        $err['price'] = 'required, number >= 0';
    if (!is_int($stock) || $stock < 0)
        $err['stock'] = 'integer >= 0';
}

try {
    switch ($method) {
        case 'GET':
            if ($id !== null) {
                $r = row($pdo, $id);
                $r ? out(200, $r) : out(404, ['error' => 'not found']);
            }
            $all = $pdo->query('SELECT id FROM products ORDER BY id')->fetchAll();
            out(200, array_map(fn($x) => row($pdo, (int)$x['id']), $all));

        case 'POST':
            if ($err) out(422, ['error' => 'validation', 'fields' => $err]);
            $pdo->prepare('INSERT INTO products (name, price, stock) VALUES (?, ?, ?)')
                ->execute([trim($name), $price, $stock]);
            out(201, row($pdo, (int)$pdo->lastInsertId()));

        case 'PUT':
            if ($id === null || !row($pdo, $id)) out(404, ['error' => 'not found']);
            if ($err) out(422, ['error' => 'validation', 'fields' => $err]);
            $pdo->prepare('UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?')
                ->execute([trim($name), $price, $stock, $id]);
            out(200, row($pdo, $id));

        case 'DELETE':
            if ($id === null || !row($pdo, $id)) out(404, ['error' => 'not found']);
            $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
            out(200, ['deleted' => true]);

        default:
            out(405, ['error' => 'method not allowed']);
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    out(500, ['error' => 'server error']);
}

http_response_code(501);
echo json_encode(['error' => 'not implemented']);
