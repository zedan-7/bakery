<?php
declare(strict_types=1);

namespace SweetCrumbs\Services;

use InvalidArgumentException;
use PDO;
use SweetCrumbs\Gateways\PaymentGateway;
use SweetCrumbs\Repositories\CakeRequestRepository;
use SweetCrumbs\Repositories\OrderRepository;
use SweetCrumbs\Repositories\ProductRepository;

final class CakeWorkflowService {
    public function __construct(private PDO $pdo, private CakeRequestRepository $cakes) {}

    public function submitRequest(int $userId, array $data): int {
        $occasion = trim((string)($data['occasion'] ?? ''));
        $size = trim((string)($data['size'] ?? ''));
        $flavor = trim((string)($data['flavor'] ?? ''));
        $date = trim((string)($data['date'] ?? ''));
        $name = trim((string)($data['name'] ?? ''));
        $phone = trim((string)($data['phone'] ?? ''));
        $method = trim((string)($data['method'] ?? ''));
        $design = trim((string)($data['design'] ?? ''));

        $allowedOccasions = ['Birthday', 'Graduation', 'Wedding', 'Other'];
        $allowedSizes = ['Small (6–8 people)', 'Medium (10–15 people)', 'Large (20+ people)'];
        $allowedFlavors = ['Chocolate', 'Vanilla', 'Red Velvet'];
        $allowedMethods = ['Delivery', 'Pickup'];

        if (!in_array($occasion, $allowedOccasions, true)
            || !in_array($size, $allowedSizes, true)
            || !in_array($flavor, $allowedFlavors, true)
            || !in_array($method, $allowedMethods, true)
            || !preg_match('/^[\p{L}][\p{L} \'\-]{1,59}$/u', $name)
            || !preg_match('/^01[0-9]{9}$/', $phone)
            || strlen($design) < 3 || strlen($design) > 1000) {
            throw new InvalidArgumentException('Please check your information. Name, phone number, and selections must be valid.');
        }

        $dateObject = \DateTimeImmutable::createFromFormat('Y-m-d', $date);
        $earliestDate = (new \DateTimeImmutable('+48 hours'))->format('Y-m-d');
        if (!$dateObject || $dateObject->format('Y-m-d') !== $date || $date < $earliestDate) {
            throw new InvalidArgumentException('Choose a date at least 48 hours from now.');
        }

        $stmt = $this->pdo->prepare(
            "INSERT INTO cake_requests (user_id, occasion, cake_size, flavor, date_needed, customer_name, phone, delivery_method, design)
             VALUES (:uid,:occasion,:size,:flavor,:date_needed,:customer_name,:phone,:method,:design)"
        );
        $stmt->execute([
            ':uid' => $userId,
            ':occasion' => $occasion,
            ':size' => $size,
            ':flavor' => $flavor,
            ':date_needed' => $date,
            ':customer_name' => $name,
            ':phone' => $phone,
            ':method' => $method,
            ':design' => $design,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function reviewRequest(int $id, string $decision, ?float $price): bool {
        if ($decision === 'approved' && ($price === null || $price <= 0)) {
            throw new InvalidArgumentException('Enter a positive price in EGP before approving.');
        }
        return $this->cakes->review($id, $decision, $decision === 'approved' ? $price : null);
    }
}

final class OrderPaymentService {
    public function __construct(
        private PDO $pdo,
        private ProductRepository $products,
        private CakeRequestRepository $cakes,
        private OrderRepository $orders,
        private PaymentGateway $gateway
    ) {}

    public function placeOrder(int $userId, array $data): array {
        $name = trim((string)($data['customer_name'] ?? ''));
        $email = trim((string)($data['email'] ?? ''));
        $phone = trim((string)($data['phone'] ?? ''));
        $method = trim((string)($data['delivery_method'] ?? ''));
        $address = trim((string)($data['delivery_address'] ?? ''));
        $items = $data['items'] ?? [];
        $pay = (($data['payment_method'] ?? '') === 'Card') ? 'Card' : 'Cash';

        if ($name === '' || strlen($name) > 100
            || $phone === '' || strlen($phone) > 20
            || !in_array($method, ['Delivery', 'Pickup'], true)
            || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))
            || ($method === 'Delivery' && $address === '')
            || !is_array($items)) {
            throw new InvalidArgumentException('Please check your name, email, phone, delivery method, and address.');
        }

        $this->pdo->beginTransaction();
        try {
            $cakes = $this->cakes->lockApprovedForUser($userId);
            if (!$items && !$cakes) {
                throw new InvalidArgumentException('Your cart has nothing ready to order (approve pending cakes first or add menu items).');
            }

            $total = 0.0;
            $clean = [];
            foreach ($cakes as $c) {
                $total += (float)$c['price'];
            }
            foreach ($items as $item) {
                $id = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT);
                $qty = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
                if (!$id || !$qty || $qty < 1 || $qty > 99) {
                    throw new InvalidArgumentException('A cart item is invalid.');
                }
                $product = $this->products->findForOrder($id);
                if (!$product || !(int)$product['is_available']) {
                    throw new InvalidArgumentException('A product in your cart is unavailable.');
                }
                $line = (float)$product['price'] * $qty;
                $total += $line;
                $clean[] = ['id' => $id, 'name' => $product['name'], 'qty' => $qty, 'price' => (float)$product['price'], 'line' => $line];
            }

            $ins = $this->pdo->prepare(
                "INSERT INTO orders (user_id,payment_method,customer_name,email,phone,delivery_method,delivery_address,total_amount)
                 VALUES (:uid,:pay,:name,:email,:phone,:method,:address,:total)"
            );
            $ins->execute([
                ':uid' => $userId,
                ':pay' => $pay,
                ':name' => $name,
                ':email' => $email !== '' ? $email : null,
                ':phone' => $phone,
                ':method' => $method,
                ':address' => $method === 'Delivery' ? $address : null,
                ':total' => $total,
            ]);
            $orderId = (int)$this->pdo->lastInsertId();

            $itemIns = $this->pdo->prepare(
                "INSERT INTO order_items (order_id,product_id,product_name,quantity,unit_price,line_total)
                 VALUES (?,?,?,?,?,?)"
            );
            foreach ($clean as $item) {
                $itemIns->execute([$orderId, $item['id'], $item['name'], $item['qty'], $item['price'], $item['line']]);
            }
            foreach ($cakes as $c) {
                $itemIns->execute([$orderId, null, 'Custom cake #' . $c['id'], 1, $c['price'], $c['price']]);
                $this->cakes->attachToOrder((int)$c['id'], $orderId);
            }

            $this->pdo->commit();
            return ['order_id' => $orderId, 'total_amount' => $total, 'payment_method' => $pay];
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) $this->pdo->rollBack();
            throw $e;
        }
    }

    public function payCardOrder(int $orderId, int $userId): array {
        $order = $this->orders->findCardOrderForUser($orderId, $userId);
        if (!$order) {
            throw new InvalidArgumentException('Order not found.');
        }
        if ($order['payment_status'] === 'paid') {
            return ['ok' => true, 'already_paid' => true];
        }
        $result = $this->gateway->charge($orderId, (float)$order['total_amount'], 'Card');
        $this->orders->recordPayment(
            $orderId,
            'TestGateway-EGP',
            (float)$order['total_amount'],
            'Card',
            $result['ok'] ? 'paid' : 'failed',
            $result['ref'] ?: null
        );
        return $result;
    }
}
