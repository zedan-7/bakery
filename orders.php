<?php
require 'lib.php'; need();
$repo = new \SweetCrumbs\Repositories\OrderRepository($pdo);
top('My orders');
echo '<table><tr><th>Order<th>Items<th>Total<th>Order Status<th>Payment<th>Date</tr>';
foreach ($repo->listByUser((int)user()['id']) as $o) {
    $payLink = ($o['payment_method']==='Card' && $o['payment_status']==='unpaid') ? ' <a href="pay.php?order='.$o['id'].'">Pay now</a>' : '';
    echo '<tr><td>#'.$o['id'].'<td>'.e($o['items']).'<td>'.e($o['total_amount']).' EGP<td>'.e($o['order_status']).'<td>'.e($o['payment_method'].', '.$o['payment_status']).$payLink.'<td>'.e($o['created_at']).'</tr>';
}
echo '</table>';
