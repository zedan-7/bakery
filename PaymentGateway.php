<?php
declare(strict_types=1);

namespace SweetCrumbs\Gateways;

interface PaymentGateway {
    /** @return array{ok:bool, ref:string, status:string} */
    public function charge(int $orderId, float $amountEgp, string $method): array;
}

final class TestPaymentGatewayAdapter implements PaymentGateway {
    public function __construct(public readonly string $gatewayName = 'TestGateway-EGP') {}

    public function charge(int $orderId, float $amountEgp, string $method): array {
        if ($amountEgp <= 0) {
            return ['ok' => false, 'ref' => '', 'status' => 'failed'];
        }
        $ref = 'TEST-' . strtoupper(bin2hex(random_bytes(5)));
        return ['ok' => true, 'ref' => $ref, 'status' => 'paid'];
    }
}
