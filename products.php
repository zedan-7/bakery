<?php
require_once __DIR__ . "/../lib.php";
header("Content-Type: application/json; charset=UTF-8");
try {
    $repo = new \SweetCrumbs\Repositories\ProductRepository($pdo);
    echo json_encode($repo->all(true), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
} catch (PDOException $error) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Products query failed."]);
}
