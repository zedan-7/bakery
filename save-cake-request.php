<?php
require_once __DIR__ . "/../lib.php";
header("Content-Type: application/json; charset=UTF-8");
if ($_SERVER["REQUEST_METHOD"] !== "POST") { http_response_code(405); echo json_encode(["success"=>false,"message"=>"Use the POST method."]); exit; }
if (!user()) { http_response_code(401); echo json_encode(["success"=>false,"message"=>"Please log in first."]); exit; }
$data = json_decode(file_get_contents("php://input"), true);
if (!is_array($data)) { http_response_code(400); echo json_encode(["success"=>false,"message"=>"Invalid JSON data."]); exit; }

try {
    $repo = new \SweetCrumbs\Repositories\CakeRequestRepository($pdo);
    $service = new \SweetCrumbs\Services\CakeWorkflowService($pdo, $repo);
    $id = $service->submitRequest((int)user()['id'], $data);
    $name = htmlspecialchars((string)($data['name'] ?? 'Customer'), ENT_QUOTES, 'UTF-8');
    echo json_encode(["success" => true, "request_id" => $id, "message" => "Thank you, $name! Your cake (#$id) is in your cart, pending approval."]);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "The request could not be saved. Please try again."]);
}
