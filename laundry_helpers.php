<?php
declare(strict_types=1);

const LAUNDRY_SERVICE_PRICES = [
    'Cuci Kering' => 7000,
    'Cuci + Setrika' => 10000,
    'Setrika Saja' => 5000,
    'Cuci' => 5000,
];

const LAUNDRY_PICKUP_FEE = 5000;
const LAUNDRY_FRAGRANCE_PRICE_PER_KG = 1000;
const LAUNDRY_EXPRESS_FEE = 10000;

function ensureLaundrySchema(PDO $pdo): void
{
    $columns = [
        'delivery_method' => "VARCHAR(20) NOT NULL DEFAULT 'dropoff'",
        'has_fragrance' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'is_express' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'delivery_date' => 'DATE DEFAULT NULL',
        'pickup_date' => 'DATE DEFAULT NULL',
    ];
    $checkColumn = $pdo->prepare(
        'SELECT COUNT(*)
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );

    foreach ($columns as $name => $definition) {
        $checkColumn->execute(['laundry_orders', $name]);
        if ((int) $checkColumn->fetchColumn() === 0) {
            $pdo->exec("ALTER TABLE laundry_orders ADD COLUMN $name $definition");
        }
    }
}

function calculateLaundryPrice(
    string $service,
    float $weight,
    string $deliveryMethod,
    bool $hasFragrance,
    bool $isExpress
): float {
    if (!isset(LAUNDRY_SERVICE_PRICES[$service])) {
        throw new InvalidArgumentException('Layanan laundry tidak valid.');
    }

    $price = LAUNDRY_SERVICE_PRICES[$service] * $weight;
    if ($deliveryMethod === 'pickup') {
        $price += LAUNDRY_PICKUP_FEE;
    } elseif ($deliveryMethod !== 'dropoff') {
        throw new InvalidArgumentException('Metode antar-jemput tidak valid.');
    }

    if ($hasFragrance) {
        $price += LAUNDRY_FRAGRANCE_PRICE_PER_KG * $weight;
    }
    if ($isExpress) {
        $price += LAUNDRY_EXPRESS_FEE;
    }

    return round($price, 2);
}

function isValidLaundryDate(string $date): bool
{
    $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    $errors = DateTimeImmutable::getLastErrors();

    return $parsedDate !== false
        && $parsedDate->format('Y-m-d') === $date
        && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
}

