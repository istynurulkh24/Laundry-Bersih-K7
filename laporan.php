<?php
session_start();
require_once __DIR__ . '/laundry_helpers.php';

$host = "localhost";
$database = "laundry7_db";
$username = "root";
$password = "";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$database;charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    ensureLaundrySchema($pdo);
} catch (PDOException $error) {
    http_response_code(500);
    error_log($error->getMessage());
    exit("Database gagal dihubungkan atau diperbarui. Pastikan MySQL aktif dan database laundry7_db sudah dibuat.");
}

$pesan = "";
$editId = isset($_GET["edit"]) ? (int) $_GET["edit"] : 0;
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (($_POST["action"] ?? "") === "delete") {
        $id = filter_var($_POST["id"] ?? "", FILTER_VALIDATE_INT);
        $token = (string) ($_POST["csrf_token"] ?? "");

        if ($id === false || $id < 1) {
            $pesan = "Transaksi tidak valid.";
        } elseif (!hash_equals($_SESSION["csrf_token"], $token)) {
            $pesan = "Permintaan tidak valid. Muat ulang halaman dan coba lagi.";
        } else {
            try {
                $hapus = $pdo->prepare("DELETE FROM laundry_orders WHERE id = ?");
                $hapus->execute([$id]);

                if ($hapus->rowCount() === 0) {
                    $pesan = "Transaksi tidak ditemukan atau sudah dihapus.";
                } else {
                    header("Location: laporan.php?status=dihapus");
                    exit;
                }
            } catch (PDOException $error) {
                error_log($error->getMessage());
                $pesan = "Transaksi gagal dihapus.";
            }
        }
    } else {
        $id = (int) ($_POST["id"] ?? 0);
        $tanggalInput = trim($_POST["created_at"] ?? "");
        $deliveryDateInput = trim($_POST["delivery_date"] ?? "");
        $pickupDateInput = trim($_POST["pickup_date"] ?? "");
        $nama = trim($_POST["customer_name"] ?? "");
        $telepon = trim($_POST["phone"] ?? "");
        $layanan = trim($_POST["service"] ?? "");
        $beratInput = (string) ($_POST["weight"] ?? "");
        $catatan = trim($_POST["notes"] ?? "");
        $deliveryMethod = (string) ($_POST["delivery_method"] ?? "");
        $hasFragrance = ($_POST["has_fragrance"] ?? "") === "1";
        $isExpress = ($_POST["is_express"] ?? "") === "1";
        $tanggalValid = DateTime::createFromFormat("!Y-m-d\TH:i", $tanggalInput);

        if ($telepon !== "" && !preg_match('/\A[0-9]{1,20}\z/', $telepon)) {
            $pesan = "Nomor telepon hanya boleh berisi angka, maksimal 20 digit.";
            $editId = $id;
        } elseif (
            !isValidLaundryDate($deliveryDateInput) ||
            !isValidLaundryDate($pickupDateInput)
        ) {
            $pesan = "Tanggal pengantaran dan pengambilan wajib diisi dengan tanggal yang valid.";
            $editId = $id;
        } elseif ($pickupDateInput < $deliveryDateInput) {
            $pesan = "Tanggal pengambilan tidak boleh lebih awal dari tanggal pengantaran.";
            $editId = $id;
        } elseif (
            $id < 1 ||
            !hash_equals($_SESSION["csrf_token"], (string) ($_POST["csrf_token"] ?? "")) ||
            !$tanggalValid ||
            $tanggalValid->format("Y-m-d\TH:i") !== $tanggalInput ||
            $nama === "" ||
            $telepon === "" ||
            !isset(LAUNDRY_SERVICE_PRICES[$layanan]) ||
            !is_numeric($beratInput) ||
            (float) $beratInput <= 0 ||
            (float) $beratInput > 100 ||
            !in_array($deliveryMethod, ["dropoff", "pickup"], true)
        ) {
            $pesan = "Data tidak valid atau sesi kedaluwarsa. Periksa kembali isian formulir dan coba lagi.";
            $editId = $id;
        } else {
            try {
                $price = calculateLaundryPrice(
                    $layanan,
                    (float) $beratInput,
                    $deliveryMethod,
                    $hasFragrance,
                    $isExpress
                );
                $update = $pdo->prepare(
                    "UPDATE laundry_orders
                     SET created_at = ?, delivery_date = ?, pickup_date = ?, customer_name = ?, phone = ?, service = ?, weight = ?, price = ?, notes = ?,
                         delivery_method = ?, has_fragrance = ?, is_express = ?
                     WHERE id = ?"
                );
                $update->execute([
                    str_replace("T", " ", $tanggalInput) . ":00",
                    $deliveryDateInput,
                    $pickupDateInput,
                    $nama,
                    $telepon,
                    $layanan,
                    $beratInput,
                    $price,
                    $catatan,
                    $deliveryMethod,
                    $hasFragrance ? 1 : 0,
                    $isExpress ? 1 : 0,
                    $id
                ]);

                header("Location: laporan.php?status=sukses");
                exit;
            } catch (RuntimeException | InvalidArgumentException $error) {
                error_log($error->getMessage());
                $pesan = $error instanceof PDOException
                    ? "Perubahan gagal disimpan. Periksa struktur tabel laundry_orders."
                    : $error->getMessage();
                $editId = $id;
            }
        }
    }
}

$dataEdit = null;
if ($editId > 0) {
    $cariData = $pdo->prepare("SELECT * FROM laundry_orders WHERE id = ?");
    $cariData->execute([$editId]);
    $dataEdit = $cariData->fetch(PDO::FETCH_ASSOC);

    if (!$dataEdit && $pesan === "") {
        $pesan = "Data transaksi tidak ditemukan.";
    }
}

$transaksi = $pdo->query("SELECT * FROM laundry_orders ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
$jumlahTransaksi = count($transaksi);
$totalPendapatan = array_sum(array_column($transaksi, "price"));
$totalCucian = array_sum(array_column($transaksi, "weight"));
$statusMessages = [
    "sukses" => "Data berhasil diperbarui.",
    "dihapus" => "Transaksi berhasil dihapus.",
];
$status = $_GET["status"] ?? "";
$statusMessage = is_string($status) ? ($statusMessages[$status] ?? null) : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Transaksi - Laundry Bersih K7</title>
    <link rel="stylesheet" href="laporan.css">
</head>
<body>
    <nav class="navbar">
        <div class="navbar-content">
            <a class="brand" href="home.php">Laundry Bersih K7</a>
            <div class="menu">
                <a href="home.php">Beranda</a>
                <a href="tambahData.php">Pesanan</a>
                <a href="laporan.php">Laporan</a>
            </div>
            
        </div>
    </nav>

    <main class="container">
        <section class="card">
            <a class="tombol tombol-beranda" href="home.php">Kembali ke Beranda</a>
            <h1>Laporan Transaksi</h1>

            <div class="ringkasan">
               
                <div class="ringkasan-item">
                    <span>Total Pendapatan</span>
                    <strong>Rp<?= number_format($totalPendapatan, 0, ",", ".") ?></strong>
                </div>
                 <div class="ringkasan-item">
                    <span>Jumlah Transaksi</span>
                    <strong><?= $jumlahTransaksi ?></strong>
                </div>
                <div class="ringkasan-item">
                    <span>Total Cucian</span>
                    <strong><?= number_format($totalCucian, 1, ",", ".") ?> kg</strong>
                </div>
            </div>

            <?php if ($statusMessage !== null): ?>
                <p class="pesan pesan-sukses"><?= $statusMessage ?></p>
            <?php endif; ?>

            <?php if ($pesan !== ""): ?>
                <p class="pesan"><?= htmlspecialchars($pesan, ENT_QUOTES, "UTF-8") ?></p>
            <?php endif; ?>

            <?php if ($dataEdit): ?>
                
                <form class="form-edit" id="form-edit" method="post" action="laporan.php#form-edit">
                    <h2>Edit Data Transaksi</h2>
                    <input type="hidden" name="id" value="<?= (int) $dataEdit["id"] ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">
                    <div class="form-grid">
                        <div>
                            <label for="created_at">Tanggal</label>
                            <input type="datetime-local" id="created_at" name="created_at" required
                                   value="<?= htmlspecialchars(date("Y-m-d\TH:i", strtotime($dataEdit["created_at"])), ENT_QUOTES, "UTF-8") ?>">
                        </div>
                        <div>
                            <label for="delivery_date">Tanggal pengantaran pakaian bersih</label>
                            <input type="date" id="delivery_date" name="delivery_date" required
                                   value="<?= htmlspecialchars($dataEdit["delivery_date"] ?? "", ENT_QUOTES, "UTF-8") ?>">
                        </div>
                        <div>
                            <label for="pickup_date">Tanggal pengambilan oleh pelanggan</label>
                            <input type="date" id="pickup_date" name="pickup_date" required
                                   value="<?= htmlspecialchars($dataEdit["pickup_date"] ?? "", ENT_QUOTES, "UTF-8") ?>">
                        </div>
                        <div>
                            <label for="customer_name">Nama Pelanggan</label>
                            <input type="text" id="customer_name" name="customer_name" maxlength="100" required
                                   value="<?= htmlspecialchars($dataEdit["customer_name"], ENT_QUOTES, "UTF-8") ?>">
                        </div>
                        <div>
                            <label for="phone">Telepon</label>
                            <input type="tel" id="phone" name="phone" inputmode="numeric" pattern="[0-9]{1,20}" maxlength="20" required
                                   oninput="this.value = this.value.replace(/[^0-9]/g, '')"
                                   value="<?= htmlspecialchars($dataEdit["phone"], ENT_QUOTES, "UTF-8") ?>">
                        </div>
                        <div>
                            <label for="service">Layanan</label>
                            <select id="service" name="service" required>
                                <?php foreach (LAUNDRY_SERVICE_PRICES as $pilihan => $hargaPerKg): ?>
                                    <option value="<?= htmlspecialchars($pilihan, ENT_QUOTES, "UTF-8") ?>"
                                        <?= $dataEdit["service"] === $pilihan ? "selected" : "" ?>>
                                        <?= htmlspecialchars($pilihan, ENT_QUOTES, "UTF-8") ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label for="weight">Berat (kg)</label>
                            <input type="number" id="weight" name="weight" min="0.1" max="100" step="0.1" required
                                   value="<?= htmlspecialchars($dataEdit["weight"], ENT_QUOTES, "UTF-8") ?>">
                        </div>
                        <div>
                            <label for="price">Total (Rp)</label>
                            <input type="number" id="price" value="<?= htmlspecialchars($dataEdit["price"], ENT_QUOTES, "UTF-8") ?>" readonly>
                            <span class="field-help">Total dihitung ulang dari layanan, berat, dan pilihan tambahan saat disimpan.</span>
                        </div>
                        <div>
                            <label for="notes">Catatan</label>
                            <input type="text" id="notes" name="notes" maxlength="500"
                                   value="<?= htmlspecialchars($dataEdit["notes"], ENT_QUOTES, "UTF-8") ?>">
                        </div>
                        <fieldset class="choice-group">
                            <legend>Metode antar-jemput</legend>
                            <label class="choice-option">
                                <input type="radio" name="delivery_method" value="dropoff" required
                                    <?= ($dataEdit["delivery_method"] ?? "dropoff") === "dropoff" ? "checked" : "" ?>>
                                Antar sendiri (gratis)
                            </label>
                            <label class="choice-option">
                                <input type="radio" name="delivery_method" value="pickup"
                                    <?= ($dataEdit["delivery_method"] ?? "dropoff") === "pickup" ? "checked" : "" ?>>
                                Jemput &amp; antar (Rp<?= number_format(LAUNDRY_PICKUP_FEE, 0, ",", ".") ?>/transaksi)
                            </label>
                        </fieldset>
                        <fieldset class="choice-group">
                            <legend>Layanan tambahan</legend>
                            <label class="choice-option">
                                <input type="checkbox" name="has_fragrance" value="1"
                                    <?= !empty($dataEdit["has_fragrance"]) ? "checked" : "" ?>>
                                Pewangi (+Rp<?= number_format(LAUNDRY_FRAGRANCE_PRICE_PER_KG, 0, ",", ".") ?>/kg)
                            </label>
                            <label class="choice-option">
                                <input type="checkbox" name="is_express" value="1"
                                    <?= !empty($dataEdit["is_express"]) ? "checked" : "" ?>>
                                Express (+Rp<?= number_format(LAUNDRY_EXPRESS_FEE, 0, ",", ".") ?>/transaksi)
                            </label>
                        </fieldset>
                    </div>
                    <button class="tombol" type="submit">Simpan Perubahan</button>
                    <a class="tombol tombol-batal" href="laporan.php">Batal</a>
                </form>
            <?php endif; ?>

            <div class="table-heading">
                <h2>Rincian Transaksi</h2>
                <div class="table-tools">
                    <label class="search-box" for="transaction-search">
                        <input type="search" id="transaction-search" aria-label="Cari riwayat transaksi" placeholder="Cari nama, telepon, layanan..." autocomplete="off">
                    </label>
                    <span class="search-result-count" id="search-result-count" aria-live="polite">
                        <?= count($transaksi) ?> transaksi
                    </span>
                </div>
            </div>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>Pengantaran</th>
                            <th>Pengambilan</th>
                            <th>Nama Pelanggan</th>
                            <th>Telepon</th>
                            <th>Layanan</th>
                            <th>Antar-jemput</th>
                            <th>Tambahan</th>
                            <th>Berat</th>
                            <th>Total</th>
                            <th>Catatan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transaksi as $index => $data): ?>
                            <tr class="transaction-row">
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars(date("d/m/Y H:i", strtotime($data["created_at"])), ENT_QUOTES, "UTF-8") ?></td>
                                <td><?= !empty($data["delivery_date"]) ? htmlspecialchars(date("d/m/Y", strtotime($data["delivery_date"])), ENT_QUOTES, "UTF-8") : "-" ?></td>
                                <td><?= !empty($data["pickup_date"]) ? htmlspecialchars(date("d/m/Y", strtotime($data["pickup_date"])), ENT_QUOTES, "UTF-8") : "-" ?></td>
                                <td><?= htmlspecialchars($data["customer_name"], ENT_QUOTES, "UTF-8") ?></td>
                                <td><?= htmlspecialchars($data["phone"], ENT_QUOTES, "UTF-8") ?></td>
                                <td><?= htmlspecialchars($data["service"], ENT_QUOTES, "UTF-8") ?></td>
                                <td><?= ($data["delivery_method"] ?? "dropoff") === "pickup" ? "Jemput & antar" : "Antar sendiri" ?></td>
                                <td>
                                    <?php
                                    $tambahan = array_filter([
                                        !empty($data["has_fragrance"]) ? "Pewangi" : null,
                                        !empty($data["is_express"]) ? "Express" : null,
                                    ]);
                                    echo $tambahan ? htmlspecialchars(implode(", ", $tambahan), ENT_QUOTES, "UTF-8") : "-";
                                    ?>
                                </td>
                                <td><?= number_format($data["weight"], 1, ",", ".") ?> kg</td>
                                <td>Rp<?= number_format($data["price"], 0, ",", ".") ?></td>
                                <td><?= htmlspecialchars($data["notes"], ENT_QUOTES, "UTF-8") ?></td>
                                <td class="aksi-cell">
                                    <a href="laporan.php?edit=<?= (int) $data["id"] ?>#form-edit">Edit</a>
                                    <form class="form-hapus" method="post" action="laporan.php"
                                          onsubmit="return confirm('Yakin ingin menghapus transaksi ini?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $data["id"] ?>">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">
                                        <button class="tombol tombol-hapus" type="submit">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="empty-search-results" hidden>
                            <td colspan="13">Tidak ada transaksi yang cocok dengan pencarian.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
    <script>
        const editForm = document.getElementById('form-edit');
        if (editForm) {
            const servicePrices = <?= json_encode(LAUNDRY_SERVICE_PRICES, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
            const priceInput = document.getElementById('price');

            function updateEditEstimate() {
                const service = editForm.elements.service.value;
                const weight = Number(editForm.elements.weight.value) || 0;
                const deliveryMethod = editForm.querySelector('[name="delivery_method"]:checked')?.value;
                let total = (servicePrices[service] || 0) * weight;

                if (deliveryMethod === 'pickup') total += <?= LAUNDRY_PICKUP_FEE ?>;
                if (editForm.elements.has_fragrance.checked) total += <?= LAUNDRY_FRAGRANCE_PRICE_PER_KG ?> * weight;
                if (editForm.elements.is_express.checked) total += <?= LAUNDRY_EXPRESS_FEE ?>;

                priceInput.value = total.toFixed(2);
            }

            editForm.addEventListener('input', updateEditEstimate);
            editForm.addEventListener('change', updateEditEstimate);
            updateEditEstimate();
        }

        const transactionSearch = document.getElementById('transaction-search');
        const transactionRows = Array.from(document.querySelectorAll('.transaction-row'));
        const emptySearchResults = document.getElementById('empty-search-results');
        const searchResultCount = document.getElementById('search-result-count');

        transactionSearch.addEventListener('input', () => {
            const query = transactionSearch.value.trim().toLocaleLowerCase('id');
            let visibleCount = 0;

            transactionRows.forEach((row) => {
                const searchableText = Array.from(row.cells)
                    .slice(1, -1)
                    .map((cell) => cell.textContent)
                    .join(' ')
                    .toLocaleLowerCase('id');
                const matches = searchableText.includes(query);
                row.hidden = !matches;
                if (matches) visibleCount += 1;
            });

            emptySearchResults.hidden = visibleCount > 0 || query === '';
            searchResultCount.textContent = `${visibleCount} transaksi${query ? ' ditemukan' : ''}`;
        });
    </script>
</body>
</html>