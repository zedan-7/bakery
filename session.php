<?php
require_once __DIR__ . "/../lib.php";
header("Content-Type: application/json; charset=UTF-8");
echo json_encode([
    "logged_in" => (bool) user(),
    "user" => user() ? ["name" => user()["name"], "role" => user()["role"]] : null
]);