<?php
require_once __DIR__ . "/../lib.php";
header("Content-Type: application/json; charset=UTF-8");
if (!user()) { echo json_encode([]); exit; }
$repo = new \SweetCrumbs\Repositories\CakeRequestRepository($pdo);
echo json_encode($repo->cartCakesForUser((int)user()['id']));
