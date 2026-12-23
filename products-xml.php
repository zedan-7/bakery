<?php
require_once __DIR__ . "/../lib.php";
header("Content-Type: application/xml; charset=UTF-8");
$repo = new \SweetCrumbs\Repositories\ProductRepository($pdo);
echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<categories>\n";
foreach ($repo->categories() as $row) {
    echo "  <category>" . htmlspecialchars($row["category"], ENT_XML1, "UTF-8") . "</category>\n";
}
echo "</categories>";
