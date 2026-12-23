<?php
require 'lib.php'; need();
$orderId = (int)($_GET['order'] ?? 0);
$ordersRepo = new \SweetCrumbs\Repositories\OrderRepository($pdo);
$productsRepo = new \SweetCrumbs\Repositories\ProductRepository($pdo);
$cakesRepo = new \SweetCrumbs\Repositories\CakeRequestRepository($pdo);
$gateway = new \SweetCrumbs\Gateways\TestPaymentGatewayAdapter();
$service = new \SweetCrumbs\Services\OrderPaymentService($pdo, $productsRepo, $cakesRepo, $ordersRepo, $gateway);

$o = $ordersRepo->findCardOrderForUser($orderId, (int)user()['id']);
if (!$o) exit('Order not found');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check();
    $service->payCardOrder($orderId, (int)user()['id']);
    header('Location: orders.php');
    exit;
}

top('Secure checkout (test gateway)');
echo '<p>Order #'.$o['id'].': '.e($o['total_amount']).' EGP. Test gateway only — do not enter a real card.</p>';
?>
<form method="post"><?=field()?><input placeholder="4242 4242 4242 4242" pattern="(\d{4} ?){3}\d{4}" required> <input placeholder="MM/YY" pattern="(0[1-9]|1[0-2])/\d\d" required> <input placeholder="CVV" pattern="\d{3}" required> <button class="btn dark">Pay</button></form>
