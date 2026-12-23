<?php
declare(strict_types=1);

namespace SweetCrumbs\Repositories;

use PDO;

final class ProductRepository {
    public function __construct(private PDO $pdo) {}

    public function all(bool $onlyAvailable = false): array {
        $sql = "SELECT id, name, category, price, badge, image, is_available FROM products";
        if ($onlyAvailable) $sql .= " WHERE is_available = 1";
        $sql .= " ORDER BY id";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function categories(): array {
        return $this->pdo->query("SELECT DISTINCT category FROM products WHERE is_available = 1 ORDER BY category")->fetchAll();
    }

    public function findForOrder(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT id, name, price, is_available FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(string $name, string $category, float $price, string $badge, string $image): void {
        $stmt = $this->pdo->prepare("INSERT INTO products (name, category, price, badge, image, is_available) VALUES (?,?,?,?,?,1)");
        $stmt->execute([$name, $category, $price, $badge, $image]);
    }

    public function updateAvailability(int $id, bool $available): void {
        $stmt = $this->pdo->prepare("UPDATE products SET is_available = ? WHERE id = ?");
        $stmt->execute([$available ? 1 : 0, $id]);
    }
}

final class CakeRequestRepository {
    public function __construct(private PDO $pdo) {}

    public function listByUser(int $userId): array {
        $stmt = $this->pdo->prepare("SELECT * FROM cake_requests WHERE user_id = ? ORDER BY id DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function cartCakesForUser(int $userId): array {
        $stmt = $this->pdo->prepare("SELECT id, occasion, flavor, cake_size, date_needed, status, price FROM cake_requests WHERE user_id = ? AND order_id IS NULL AND status <> 'rejected' ORDER BY id DESC");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function all(): array {
        return $this->pdo->query("SELECT * FROM cake_requests ORDER BY id DESC")->fetchAll();
    }

    public function review(int $id, string $decision, ?float $price): bool {
        if ($decision === 'approved') {
            $stmt = $this->pdo->prepare("UPDATE cake_requests SET status='approved', price=? WHERE id=? AND order_id IS NULL AND status='pending'");
            $stmt->execute([$price, $id]);
        } else {
            $stmt = $this->pdo->prepare("UPDATE cake_requests SET status='rejected', price=NULL WHERE id=? AND order_id IS NULL AND status='pending'");
            $stmt->execute([$id]);
        }
        return $stmt->rowCount() > 0;
    }

    public function lockApprovedForUser(int $userId): array {
        $stmt = $this->pdo->prepare("SELECT id, price FROM cake_requests WHERE user_id = ? AND status = 'approved' AND order_id IS NULL FOR UPDATE");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function attachToOrder(int $cakeId, int $orderId): void {
        $stmt = $this->pdo->prepare("UPDATE cake_requests SET order_id = ? WHERE id = ?");
        $stmt->execute([$orderId, $cakeId]);
    }
}

final class OrderRepository {
    public function __construct(private PDO $pdo) {}

    public function listByUser(int $userId): array {
        $sql = "SELECT o.*,
                (SELECT GROUP_CONCAT(CONCAT(quantity,' x ',product_name) SEPARATOR ', ') FROM order_items WHERE order_id = o.id) AS items
                FROM orders o WHERE o.user_id = ? ORDER BY o.id DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function all(): array {
        $sql = "SELECT o.*,
                (SELECT GROUP_CONCAT(CONCAT(quantity,' x ',product_name) SEPARATOR ', ') FROM order_items WHERE order_id = o.id) AS items
                FROM orders o ORDER BY o.id DESC";
        return $this->pdo->query($sql)->fetchAll();
    }

    public function findCardOrderForUser(int $orderId, int $userId): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ? AND payment_method = 'Card'");
        $stmt->execute([$orderId, $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updateStatus(int $orderId, string $status): void {
        $stmt = $this->pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
        $stmt->execute([$status, $orderId]);
    }

    public function recordPayment(int $orderId, string $gateway, float $amount, string $method, string $status, ?string $ref): void {
        $stmt = $this->pdo->prepare("INSERT INTO payments (order_id, gateway, amount_egp, method, status, transaction_ref, paid_at) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([$orderId, $gateway, $amount, $method, $status, $ref, $status === 'paid' ? date('Y-m-d H:i:s') : null]);
        if ($status === 'paid') {
            $u = $this->pdo->prepare("UPDATE orders SET payment_status = 'paid' WHERE id = ?");
            $u->execute([$orderId]);
        }
    }
}
