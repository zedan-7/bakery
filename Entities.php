<?php
declare(strict_types=1);

namespace SweetCrumbs\Domain;

abstract class User {
    public function __construct(
        public readonly int $id,
        public string $fullName,
        public string $email,
        public readonly string $role
    ) {}
}

final class Customer extends User {
    public function __construct(int $id, string $fullName, string $email, public ?string $defaultAddress = null) {
        parent::__construct($id, $fullName, $email, 'customer');
    }
}

final class Admin extends User {
    public function __construct(int $id, string $fullName, string $email, public string $adminLevel = 'manager') {
        parent::__construct($id, $fullName, $email, 'admin');
    }
}

final class Product {
    public function __construct(
        public readonly int $id,
        public string $name,
        public string $category,
        public float $priceEgp,
        public string $badge,
        public string $imagePath,
        public bool $isAvailable = true
    ) {}
}

final class CustomCakeRequest {
    public function __construct(
        public readonly int $id,
        public readonly int $userId,
        public string $occasion,
        public string $cakeSize,
        public string $flavor,
        public string $dateNeeded,
        public string $status,
        public ?float $quotedPrice = null,
        public ?int $orderId = null
    ) {}

    public function isPending(): bool { return $this->status === 'pending'; }
    public function isApproved(): bool { return $this->status === 'approved'; }
}

final class OrderItem {
    public function __construct(
        public readonly ?int $productId,
        public readonly string $productName,
        public readonly int $quantity,
        public readonly float $unitPriceEgp
    ) {}

    public function getSubtotal(): float { return $this->quantity * $this->unitPriceEgp; }
}

final class Order {
    /** @param OrderItem[] $items */
    public function __construct(
        public readonly int $id,
        public readonly int $userId,
        public readonly float $totalAmountEgp,
        public readonly string $deliveryMethod,
        public string $orderStatus,
        public readonly string $paymentMethod,
        public string $paymentStatus,
        public array $items = []
    ) {}
}

final class Payment {
    public function __construct(
        public readonly int $id,
        public readonly int $orderId,
        public readonly float $amountEgp,
        public readonly string $method,
        public string $status,
        public ?string $transactionRef = null
    ) {}
}
