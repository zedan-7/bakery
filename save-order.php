<?php
require_once __DIR__ . "/../lib.php";
header("Content-Type: application/json; charset=UTF-8");
if ($_SERVER["REQUEST_METHOD"] !== "POST") { http_response_code(405); echo json_encode(["success"=>false,"message"=>"Use the POST method."]); exit; }
if (!user()) { http_response_code(401); echo json_encode(["success"=>false,"message"=>"Please log in first."]); exit; }
$data = json_decode(file_get_contents("php://input"), true);
if (!is_array($data)) { http_response_code(400); echo json_encode(["success"=>false,"message"=>"Invalid order details."]); exit; }

try {
    $productsRepo = new \SweetCrumbs\Repositories\ProductRepository($pdo);
    $cakesRepo = new \SweetCrumbs\Repositories\CakeRequestRepository($pdo);
    $ordersRepo = new \SweetCrumbs\Repositories\OrderRepository($pdo);
    $gateway = new \SweetCrumbs\Gateways\TestPaymentGatewayAdapter();
    $service = new \SweetCrumbs\Services\OrderPaymentService($pdo, $productsRepo, $cakesRepo, $ordersRepo, $gateway);
    $res = $service->placeOrder((int)user()['id'], $data);
    echo json_encode(["success" => true] + $res);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "The order could not be saved. Check the checkout tables in phpMyAdmin."]);
}
