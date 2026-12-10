<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/laundry_helpers.php';

$pdo = null;
$databaseError = '';
$formError = '';
$formValues = [
    'customer_name' => '',
    'phone' => '',
    'service' => '',
    'weight' => '',
    'notes' => '',
    'delivery_method' => 'dropoff',
    'has_fragrance' => '',
    'is_express' => '',
    'delivery_date' => '',
    'pickup_date' => '',
];

try {
    $pdo = new PDO(
        'mysql:host=localhost;dbname=laundry7_db;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    ensureLaundrySchema($pdo);
} catch (PDOException $exception) {
    error_log($exception->getMessage());
    $databaseError = 'Database belum terhubung. Pastikan MySQL aktif dan jalankan file database.sql.';
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo instanceof PDO) {
    foreach ($formValues as $field => $value) {
        $formValues[$field] = trim((string) ($_POST[$field] ?? ''));
    }

    $weight = filter_var($formValues['weight'], FILTER_VALIDATE_FLOAT);
    $hasFragrance = $formValues['has_fragrance'] === '1';
    $isExpress = $formValues['is_express'] === '1';

    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $formError = 'Permintaan tidak valid. Muat ulang halaman dan coba lagi.';
    } elseif ($formValues['customer_name'] === '' || $formValues['phone'] === '') {
        $formError = 'Nama pelanggan dan nomor telepon wajib diisi.';
    } elseif (!preg_match('/\A[0-9]{1,20}\z/', $formValues['phone'])) {
        $formError = 'Nomor telepon hanya boleh berisi angka, maksimal 20 digit.';
    } elseif (!isset(LAUNDRY_SERVICE_PRICES[$formValues['service']])) {
        $formError = 'Silakan pilih layanan yang tersedia.';
    } elseif ($weight === false || $weight <= 0 || $weight > 100) {
        $formError = 'Berat cucian harus lebih dari 0 dan maksimal 100 kg.';
    } elseif (!in_array($formValues['delivery_method'], ['dropoff', 'pickup'], true)) {
        $formError = 'Silakan pilih metode antar-jemput yang tersedia.';
    } elseif (
        !isValidLaundryDate($formValues['delivery_date']) ||
        !isValidLaundryDate($formValues['pickup_date'])
    ) {
        $formError = 'Tanggal pengantaran dan pengambilan wajib diisi dengan tanggal yang valid.';
    } elseif ($formValues['pickup_date'] < $formValues['delivery_date']) {
        $formError = 'Tanggal pengambilan tidak boleh lebih awal dari tanggal pengantaran.';
    } else {
        try {
            $price = calculateLaundryPrice(
                $formValues['service'],
                (float) $weight,
                $formValues['delivery_method'],
                $hasFragrance,
                $isExpress
            );
            $statement = $pdo->prepare(
                'INSERT INTO laundry_orders
                    (customer_name, phone, service, weight, price, notes, delivery_method, has_fragrance, is_express, delivery_date, pickup_date)
                 VALUES
                    (:customer_name, :phone, :service, :weight, :price, :notes, :delivery_method, :has_fragrance, :is_express, :delivery_date, :pickup_date)'
            );
            $statement->execute([
                'customer_name' => $formValues['customer_name'],
                'phone' => $formValues['phone'],
                'service' => $formValues['service'],
                'weight' => $weight,
                'price' => $price,
                'notes' => $formValues['notes'],
                'delivery_method' => $formValues['delivery_method'],
                'has_fragrance' => $hasFragrance ? 1 : 0,
                'is_express' => $isExpress ? 1 : 0,
                'delivery_date' => $formValues['delivery_date'],
                'pickup_date' => $formValues['pickup_date'],
            ]);

            header('Location: tambahData.php?saved=1');
            exit;
        } catch (RuntimeException | InvalidArgumentException $exception) {
            error_log($exception->getMessage());
            if ($exception instanceof PDOException) {
                $databaseError = 'Pesanan gagal disimpan. Pastikan struktur tabel tersedia dengan menjalankan database.sql.';
            } else {
                $formError = $exception->getMessage();
            }
        }
    }
}

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Laundry — Laundry Bersih K7</title>
    <link rel="stylesheet" href="tambahData.css">
</head>
<body>
    <header class="navbar">
        <div class="nav-inner">
            <a class="brand" href="home.php">Laundry Bersih K7</a>
            <nav aria-label="Navigasi utama">
                <a href="home.php">Beranda</a>
                <a href="tambahData.php">Pesanan</a>
                <a href="laporan.php">Laporan</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <section class="panel form-panel" id="form">
            <div class="panel-heading">
                <h2>Pesanan</h2>
            </div>
            <?php if (isset($_GET['saved'])): ?>
                <div class="notice notice-success">Data laundry berhasil ditambahkan, silahkan cek di menu Laporan.</div>
            <?php endif; ?>
            <?php if ($databaseError !== ''): ?>
                <div class="notice notice-error"><?= escape($databaseError) ?></div>
            <?php endif; ?>
            <?php if ($formError !== ''): ?>
                <div class="notice notice-error"><?= escape($formError) ?></div>
            <?php endif; ?>
            <form method="post" action="tambahData.php">
                <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
                <div class="form-row">
                    <label>Nama pelanggan
                        <input type="text" name="customer_name" maxlength="100" required value="<?= escape($formValues['customer_name']) ?>">
                    </label>
                    <label>Nomor telepon
                        <input type="tel" name="phone" inputmode="numeric" pattern="[0-9]{1,20}" maxlength="20" required
                               oninput="this.value = this.value.replace(/[^0-9]/g, '')" value="<?= escape($formValues['phone']) ?>">
                    </label>
                </div>
                <div class="form-row">
                    <label>Jenis layanan
                        <select name="service" required>
                            <option value="">Pilih layanan</option>
                            <?php foreach (LAUNDRY_SERVICE_PRICES as $name => $price): ?>
                                <option value="<?= escape($name) ?>" <?= $formValues['service'] === $name ? 'selected' : '' ?>>
                                    <?= escape($name) ?> (Rp<?= number_format($price, 0, ',', '.') ?>/kg)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Berat (kg)
                        <input type="number" name="weight" min="0.1" max="100" step="0.1" required value="<?= escape($formValues['weight']) ?>">
                    </label>
                </div>
                <div class="form-row">
                    <label>Tanggal pengantaran pakaian 
                        <input type="date" name="delivery_date" required value="<?= escape($formValues['delivery_date']) ?>">
                    </label>
                    <label>Tanggal pengambilan oleh pelanggan
                        <input type="date" name="pickup_date" required value="<?= escape($formValues['pickup_date']) ?>">
                    </label>
                </div>
                <div class="form-row">
                    <fieldset class="choice-group">
                        <legend>Metode antar-jemput</legend>
                        <label class="choice-option">
                            <input type="radio" name="delivery_method" value="dropoff" required <?= $formValues['delivery_method'] === 'dropoff' ? 'checked' : '' ?>>
                            Antar sendiri (gratis)
                        </label>
                        <label class="choice-option">
                            <input type="radio" name="delivery_method" value="pickup" <?= $formValues['delivery_method'] === 'pickup' ? 'checked' : '' ?>>
                            Jemput &amp; antar (Rp<?= number_format(LAUNDRY_PICKUP_FEE, 0, ',', '.') ?>/transaksi)
                        </label>
                    </fieldset>
                    <fieldset class="choice-group">
                        <legend>Layanan tambahan</legend>
                        <label class="choice-option">
                            <input type="checkbox" name="has_fragrance" value="1" <?= $formValues['has_fragrance'] === '1' ? 'checked' : '' ?>>
                            Pewangi (+Rp<?= number_format(LAUNDRY_FRAGRANCE_PRICE_PER_KG, 0, ',', '.') ?>/kg)
                        </label>
                        <label class="choice-option">
                            <input type="checkbox" name="is_express" value="1" <?= $formValues['is_express'] === '1' ? 'checked' : '' ?>>
                            Express (+Rp<?= number_format(LAUNDRY_EXPRESS_FEE, 0, ',', '.') ?>/transaksi)
                        </label>
                    </fieldset>
                </div>
                <label>Catatan
                    <textarea name="notes" rows="3" maxlength="500"><?= escape($formValues['notes']) ?></textarea>
                </label>
                <div class="price-preview">
                    <span>Estimasi total</span>
                    <strong id="estimated-price">Rp0</strong>
                </div>
                <button class="button" type="submit">Simpan Data</button>
            </form>
        </section>
        <section class="description" id="deskripsi">
            <h2>Deskripsi</h2>
            <p>Website untuk mencatat pesanan laundry.</p>
        </section>

        
    </main>
    <script>
        const orderForm = document.querySelector('.form-panel form');
        const servicePrices = <?= json_encode(LAUNDRY_SERVICE_PRICES, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        const priceOutput = document.getElementById('estimated-price');

        function updateOrderEstimate() {
            const service = orderForm.elements.service.value;
            const weight = Number(orderForm.elements.weight.value) || 0;
            const deliveryMethod = orderForm.querySelector('[name="delivery_method"]:checked')?.value;
            let total = (servicePrices[service] || 0) * weight;

            if (deliveryMethod === 'pickup') total += <?= LAUNDRY_PICKUP_FEE ?>;
            if (orderForm.elements.has_fragrance.checked) total += <?= LAUNDRY_FRAGRANCE_PRICE_PER_KG ?> * weight;
            if (orderForm.elements.is_express.checked) total += <?= LAUNDRY_EXPRESS_FEE ?>;

            priceOutput.textContent = new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0
            }).format(total);
        }

        orderForm.addEventListener('input', updateOrderEstimate);
        orderForm.addEventListener('change', updateOrderEstimate);
        updateOrderEstimate();
    </script>
</body>
</html>