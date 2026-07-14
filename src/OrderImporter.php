<?php

class OrderImporter
{
    private const TAX_RATE = 0.18;

    public function __construct(private PDO $pdo)
    {
    }

    public function import(string $jsonPath): array
    {
        if (!file_exists($jsonPath)) {
            throw new RuntimeException("JSON file not found: {$jsonPath}");
        }

        $payload = json_decode(file_get_contents($jsonPath), true);

        if (!is_array($payload)) {
            throw new RuntimeException('The JSON file must contain an array of orders.');
        }

        $summary = [
            'processed' => 0,
            'failed' => 0,
            'duplicates_updated' => 0,
        ];

        foreach ($payload as $index => $rawOrder) {
            try {
                $order = $this->normalizeOrder($rawOrder);
                $wasDuplicate = $this->orderExists($order['order_id']);
                $this->saveProcessedOrder($order);

                $summary['processed']++;
                if ($wasDuplicate) {
                    $summary['duplicates_updated']++;
                }
            } catch (Throwable $exception) {
                $summary['failed']++;
                $this->logImportError($rawOrder, "Record " . ($index + 1) . ': ' . $exception->getMessage());
            }
        }

        return $summary;
    }

    private function normalizeOrder(array $rawOrder): array
    {
        $requiredFields = ['order_id', 'customer_name', 'item_weight_kg', 'purchase_amount', 'order_date'];

        foreach ($requiredFields as $field) {
            if (!array_key_exists($field, $rawOrder)) {
                throw new InvalidArgumentException("Missing required field: {$field}");
            }
        }

        if (!is_numeric($rawOrder['item_weight_kg']) || (float) $rawOrder['item_weight_kg'] <= 0) {
            throw new InvalidArgumentException('Item weight must be a positive number.');
        }

        if (!is_numeric($rawOrder['purchase_amount']) || (float) $rawOrder['purchase_amount'] < 0) {
            throw new InvalidArgumentException('Purchase amount must be zero or greater.');
        }

        $date = DateTime::createFromFormat('Y-m-d H:i:s', (string) $rawOrder['order_date']);
        $dateErrors = DateTime::getLastErrors();

        if (
            !$date
            || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
        ) {
            throw new InvalidArgumentException('Order date must use the format YYYY-MM-DD HH:MM:SS.');
        }

        $weight = round((float) $rawOrder['item_weight_kg'], 2);
        $subtotal = round((float) $rawOrder['purchase_amount'], 2);
        $deliveryFee = $this->calculateDeliveryFee($weight);
        $tax = round($subtotal * self::TAX_RATE, 2);
        $finalTotal = round($subtotal + $tax + $deliveryFee, 2);

        return [
            'order_id' => trim((string) $rawOrder['order_id']),
            'customer_name' => strtoupper(trim((string) $rawOrder['customer_name'])),
            'weight' => $weight,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'delivery_fee' => $deliveryFee,
            'final_total' => $finalTotal,
            'status' => 'processed',
        ];
    }

    private function calculateDeliveryFee(float $weight): float
    {
        if ($weight < 5) {
            return 5.00;
        }

        if ($weight <= 15) {
            return 12.00;
        }

        return 25.00;
    }

    private function orderExists(string $orderId): bool
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM orders WHERE order_id = :order_id');
        $statement->execute(['order_id' => $orderId]);

        return (int) $statement->fetchColumn() > 0;
    }

    private function saveProcessedOrder(array $order): void
    {
        $sql = "
            INSERT INTO orders (
                order_id,
                customer_name,
                weight,
                subtotal,
                tax,
                delivery_fee,
                final_total,
                status
            ) VALUES (
                :order_id,
                :customer_name,
                :weight,
                :subtotal,
                :tax,
                :delivery_fee,
                :final_total,
                :status
            )
            ON DUPLICATE KEY UPDATE
                customer_name = VALUES(customer_name),
                weight = VALUES(weight),
                subtotal = VALUES(subtotal),
                tax = VALUES(tax),
                delivery_fee = VALUES(delivery_fee),
                final_total = VALUES(final_total),
                status = VALUES(status)
        ";

        $statement = $this->pdo->prepare($sql);
        $statement->execute($order);
    }

    private function logImportError(array $rawOrder, string $message): void
    {
        $statement = $this->pdo->prepare("
            INSERT INTO import_errors (order_id, error_message, raw_payload)
            VALUES (:order_id, :error_message, :raw_payload)
        ");

        $statement->execute([
            'order_id' => isset($rawOrder['order_id']) ? (string) $rawOrder['order_id'] : null,
            'error_message' => $message,
            'raw_payload' => json_encode($rawOrder, JSON_UNESCAPED_SLASHES),
        ]);
    }
}
