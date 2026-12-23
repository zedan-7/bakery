<?php
require 'lib.php'; need('admin');
$cakesRepo = new \SweetCrumbs\Repositories\CakeRequestRepository($pdo);
$ordersRepo = new \SweetCrumbs\Repositories\OrderRepository($pdo);
$productsRepo = new \SweetCrumbs\Repositories\ProductRepository($pdo);
$cakeService = new \SweetCrumbs\Services\CakeWorkflowService($pdo, $cakesRepo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check();
    $action = $_POST['action'] ?? '';
    if ($action === 'cake_review') {
        $ok = isset($_POST['approve']);
        $price = isset($_POST['price']) && $_POST['price'] !== '' ? (float)$_POST['price'] : null;
        try {
            $cakeService->reviewRequest((int)$_POST['id'], $ok ? 'approved' : 'rejected', $price);
        } catch (InvalidArgumentException $e) {
            $_SESSION['admin_flash'] = $e->getMessage();
        }
    } elseif ($action === 'order_status') {
        $status = $_POST['order_status'] ?? 'placed';
        if (in_array($status, ['placed','preparing','ready','delivered'], true)) {
            $ordersRepo->updateStatus((int)$_POST['order_id'], $status);
        }
    } elseif ($action === 'toggle_product') {
        $productsRepo->updateAvailability((int)$_POST['product_id'], !empty($_POST['available']));
    } elseif ($action === 'add_product') {
        $name = trim($_POST['name'] ?? '');
        $cat = trim($_POST['category'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $badge = trim($_POST['badge'] ?? 'New');
        $img = trim($_POST['image'] ?? 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=600&q=80');
        if ($name !== '' && $cat !== '' && $price > 0) {
            $productsRepo->create($name, $cat, $price, $badge ?: 'New', $img);
        }
    }
    header('Location: admin.php');
    exit;
}

top('Admin Dashboard');
if (!empty($_SESSION['admin_flash'])) {
    echo '<p style="color:#a43d2c">'.e($_SESSION['admin_flash']).'</p>';
    unset($_SESSION['admin_flash']);
}

echo '<h2>Cake requests</h2><table><tr><th>Request<th>Details<th>Status<th>Action</tr>';
foreach ($cakesRepo->all() as $c) {
    echo '<tr><td>#'.$c['id'].' '.e($c['customer_name'].' '.$c['phone']).'<td>'.e($c['occasion'].', '.$c['flavor'].', '.$c['cake_size'].', '.$c['date_needed'].': '.$c['design']).'<td>'.e($c['status']).($c['price']?' ('.e($c['price']).' EGP)':'').'<td>';
    if (!$c['order_id'] && $c['status'] === 'pending') {
        echo '<form method="post">'.field().'<input type="hidden" name="action" value="cake_review"><input type="hidden" name="id" value="'.$c['id'].'"><input type="number" step="0.01" name="price" min="1" placeholder="Price EGP"> <button name="approve">Approve</button> <button name="reject">Reject</button></form>';
    }
    echo '</td></tr>';
}
echo '</table>';

echo '<h2>All orders</h2><table><tr><th>Order<th>Customer<th>Delivery<th>Total<th>Payment<th>Status<th>Update</tr>';
foreach ($ordersRepo->all() as $o) {
    echo '<tr><td>#'.$o['id'].'<td>'.e($o['customer_name'].' '.$o['phone']).'<td>'.e($o['delivery_method'].' '.$o['delivery_address']).'<td>'.e($o['total_amount']).' EGP<td>'.e($o['payment_method'].', '.$o['payment_status']).'<td>'.e($o['order_status']).'<td>';
    echo '<form method="post">'.field().'<input type="hidden" name="action" value="order_status"><input type="hidden" name="order_id" value="'.$o['id'].'"><select name="order_status">';
    foreach (['placed','preparing','ready','delivered'] as $st) {
        $sel = $o['order_status'] === $st ? ' selected' : '';
        echo '<option value="'.$st.'"'.$sel.'>'.$st.'</option>';
    }
    echo '</select> <button>Save</button></form></td></tr>';
}
echo '</table>';

echo '<h2>Products</h2><form method="post">'.field().'<input type="hidden" name="action" value="add_product"><input name="name" placeholder="Name" required> <input name="category" placeholder="Cakes/Bread/Pastries" required> <input type="number" step="0.01" name="price" placeholder="Price EGP" required> <input name="badge" placeholder="Badge"> <button>Add product</button></form>';
echo '<table><tr><th>ID<th>Name<th>Category<th>Price<th>Available<th>Toggle</tr>';
foreach ($productsRepo->all(false) as $p) {
    $avail = (int)$p['is_available'] === 1;
    echo '<tr><td>'.$p['id'].'<td>'.e($p['name']).'<td>'.e($p['category']).'<td>'.e($p['price']).' EGP<td>'.($avail?'Yes':'No').'<td><form method="post">'.field().'<input type="hidden" name="action" value="toggle_product"><input type="hidden" name="product_id" value="'.$p['id'].'"><input type="hidden" name="available" value="'.($avail?'0':'1').'"><button>'.($avail?'Disable':'Enable').'</button></form></td></tr>';
}
echo '</table>';
