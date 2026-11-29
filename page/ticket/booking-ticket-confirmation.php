
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$base_url = rtrim(
    dirname(dirname(dirname($_SERVER['SCRIPT_NAME']))),
    '/'
);

if (!isset($_SESSION["user_id"])) {
    header("Location: " . $base_url . "/auth/login.php");
    exit;
}

require_once __DIR__ . '/../../config/config.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: booking-ticket.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

$tanggal_kunjungan = $_POST["visit-date"] ?? "";
$waktu_kunjungan = $_POST["visit-time"] ?? "";
$jenis_tiket = $_POST["ticket-type"] ?? "";

$jumlah_tiket = filter_var(
    $_POST["quantity"] ?? 0,
    FILTER_VALIDATE_INT
);

$nama_pengunjung = trim($_POST["name"] ?? "");
$email = trim($_POST["email"] ?? "");
$no_telepon = trim($_POST["phone"] ?? "");

$audio_guide = isset($_POST["audio-guide"]) ? 1 : 0;
$newsletter = isset($_POST["newsletter"]) ? 1 : 0;

$daftar_harga = [
    'adult' => 25.00,
    'under18' => 0.00,
    'student_eu' => 16.00,
    'museumkaart' => 0.00,
    'icom' => 0.00,
    'stadspas' => 0.00,
    'vereniging_rembrandt' => 0.00,
    'friends_partner' => 0.00,
    'companion' => 0.00
];

$nama_tiket = [
    'adult' => 'Adult',
    'under18' => 'Under 18',
    'student_eu' => 'Student EU/EEA',
    'museumkaart' => 'Museumkaart',
    'icom' => 'ICOM',
    'stadspas' => 'Stadspas',
    'vereniging_rembrandt' => 'Vereniging Rembrandt',
    'friends_partner' => 'Friends & Partner Passes',
    'companion' => 'Companion Ticket'
];

if (
    empty($tanggal_kunjungan) ||
    empty($waktu_kunjungan) ||
    empty($jenis_tiket) ||
    $jumlah_tiket === false ||
    empty($nama_pengunjung) ||
    empty($email)
) {
    die("Please complete all required fields.");
}

if (!array_key_exists($jenis_tiket, $daftar_harga)) {
    die("Invalid ticket type.");
}

if ($jumlah_tiket < 1 || $jumlah_tiket > 10) {
    die("Ticket quantity must be between 1 and 10.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Invalid email address.");
}

$tanggal_obj = DateTime::createFromFormat(
    'Y-m-d',
    $tanggal_kunjungan
);

if (
    !$tanggal_obj ||
    $tanggal_obj->format('Y-m-d') !== $tanggal_kunjungan ||
    $tanggal_kunjungan < date('Y-m-d')
) {
    die("Invalid visit date.");
}

$waktu_obj = DateTime::createFromFormat(
    'H:i',
    $waktu_kunjungan
);

if (
    !$waktu_obj ||
    $waktu_obj->format('H:i') !== $waktu_kunjungan
) {
    die("Invalid visit time.");
}

$harga_satuan = $daftar_harga[$jenis_tiket];
$total_harga = $harga_satuan * $jumlah_tiket;

$kurs_euro = 18000;
$total_rupiah = round($total_harga * $kurs_euro);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    mysqli_begin_transaction($conn);

    $query_booking = "
        INSERT INTO booking_tiket (
            user_id,
            tanggal_kunjungan,
            waktu_kunjungan,
            jenis_tiket,
            jumlah_tiket,
            nama_pengunjung,
            email,
            no_telepon,
            harga_satuan,
            total_harga,
            kurs_euro,
            total_rupiah,
            audio_guide,
            newsletter,
            status_booking
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
            'Pending'
        )
    ";

    $stmt_booking = mysqli_prepare($conn, $query_booking);

    mysqli_stmt_bind_param(
        $stmt_booking,
        "isssisssddiiii",
        $user_id,
        $tanggal_kunjungan,
        $waktu_kunjungan,
        $jenis_tiket,
        $jumlah_tiket,
        $nama_pengunjung,
        $email,
        $no_telepon,
        $harga_satuan,
        $total_harga,
        $kurs_euro,
        $total_rupiah,
        $audio_guide,
        $newsletter
    );

    mysqli_stmt_execute($stmt_booking);

    $id_booking = mysqli_insert_id($conn);

    mysqli_stmt_close($stmt_booking);

    $query_pembayaran = "
        INSERT INTO pembayaran (
            id_booking,
            metode_pembayaran,
            nominal_pembayaran,
            status_pembayaran
        ) VALUES (
            ?,
            'QRIS',
            ?,
            'Belum Dibayar'
        )
    ";

    $stmt_pembayaran = mysqli_prepare($conn, $query_pembayaran);

    mysqli_stmt_bind_param(
        $stmt_pembayaran,
        "ii",
        $id_booking,
        $total_rupiah
    );

    mysqli_stmt_execute($stmt_pembayaran);
    mysqli_stmt_close($stmt_pembayaran);

    mysqli_commit($conn);

    $query_detail = "
        SELECT
            b.*,
            p.metode_pembayaran,
            p.nominal_pembayaran,
            p.status_pembayaran
        FROM booking_tiket b
        INNER JOIN pembayaran p
            ON b.id_booking = p.id_booking
        WHERE b.id_booking = ?
        AND b.user_id = ?
    ";

    $stmt_detail = mysqli_prepare($conn, $query_detail);

    mysqli_stmt_bind_param(
        $stmt_detail,
        "ii",
        $id_booking,
        $user_id
    );

    mysqli_stmt_execute($stmt_detail);

    $result_detail = mysqli_stmt_get_result($stmt_detail);
    $booking = mysqli_fetch_assoc($result_detail);

    mysqli_stmt_close($stmt_detail);

    if (!$booking) {
        die("Booking information could not be found.");
    }
} catch (Throwable $e) {
    try {
        mysqli_rollback($conn);
    } catch (Throwable $rollback_error) {
    }

    die(
        "Pemesanan gagal diproses. " .
        "Silakan periksa kembali data dan database."
    );
}

$nomor_booking = 'VGM-' .
    date('Ymd', strtotime($booking['created_at'])) .
    '-' .
    str_pad($booking['id_booking'], 4, '0', STR_PAD_LEFT);

$tanggal_tampil = date(
    'd F Y',
    strtotime($booking['tanggal_kunjungan'])
);

$waktu_tampil = date(
    'H:i',
    strtotime($booking['waktu_kunjungan'])
);

$jenis_tiket_tampil =
    $nama_tiket[$booking['jenis_tiket']] ?? 'Unknown';

$total_euro_tampil = number_format(
    (float) $booking['total_harga'],
    2,
    '.',
    ','
);

$total_rupiah_tampil = number_format(
    (float) $booking['total_rupiah'],
    0,
    ',',
    '.'
);

$status_pembayaran = $booking['status_pembayaran'];

function aman($data) {
    return htmlspecialchars(
        (string) $data,
        ENT_QUOTES,
        'UTF-8'
    );
}

include __DIR__ . '/../../layout/header.php';
?>

<style>
.confirmation-subtitle {
    color: #555555;
    font-size: 16px;
    font-weight: 300;
    margin-bottom: 25px;
}

.confirmation-status {
    padding: 18px 22px;
    margin-bottom: 25px;
    border: 1px solid #f91c1c;
    border-radius: 6px;
    background-color: #ff0000;
    color: #ffffff;
}

.confirmation-status h3 {
    margin-top: 0;
    margin-bottom: 8px;
    font-size: 17px;
}

.confirmation-status p {
    margin: 0;
    font-weight: 400;
    line-height: 1.5;
}

.confirmation-card {
    padding: 25px;
    margin-bottom: 25px;
    background-color: #f7f7f7;
    border: 1px solid #dddddd;
    border-radius: 6px;
    color: #222222;
}

.confirmation-card h3 {
    margin-top: 0;
    padding-bottom: 12px;
    border-bottom: 1px solid #cccccc;
    font-size: 21px;
}

.confirmation-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 13px 0;
    border-bottom: 1px solid #dddddd;
    font-size: 15px;
}

.confirmation-row span {
    font-weight: 400;
}

.confirmation-row strong {
    text-align: right;
    overflow-wrap: anywhere;
}

.confirmation-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding-top: 18px;
    margin-top: 10px;
    font-size: 18px;
    font-weight: 700;
}

.confirmation-note {
    padding: 18px 22px;
    margin-bottom: 25px;
    border-left: 4px solid #f9d71c;
    background-color: #ffd000;
    color: #222222;
    line-height: 1.6;
    font-weight: 400;
}

.confirmation-note h3 {
    margin-top: 0;
}

.confirmation-buttons {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 20px;
}

.confirmation-buttons a {
    display: inline-block;
    padding: 12px 22px;
    border-radius: 4px;
    background-color: #f9d71c;
    color: #111111;
    text-decoration: none;
    font-weight: 700;
    transition: 0.2s;
}

.confirmation-buttons a:hover {
    background-color: #000000;
    color: #f9d71c;
}

@media (max-width: 600px) {
    .confirmation-row,
    .confirmation-total {
        align-items: flex-start;
        flex-direction: column;
        gap: 5px;
    }

    .confirmation-row strong {
        text-align: left;
    }

    .confirmation-card {
        padding: 18px;
    }

    .confirmation-buttons {
        flex-direction: column;
    }

    .confirmation-buttons a {
        text-align: center;
    }
}
</style>

<div class="body-layout">
    <?php include __DIR__ . '/../../layout/navigasi.php'; ?>

    <main>
        <h2 class="main-head">Booking Confirmation</h2>

        <p class="confirmation-subtitle">
            Your booking has been successfully recorded.
        </p>

        <div class="confirmation-status">
            <h3>
                Payment Status:
                <?= aman($status_pembayaran); ?>
            </h3>

            <?php if ($status_pembayaran === 'Belum Dibayar'): ?>
                <p>
                    Please complete your payment to proceed with
                    your booking.
                </p>
            <?php elseif ($status_pembayaran === 'Menunggu Verifikasi'): ?>
                <p>
                    Your payment proof has been submitted.
                    Please wait for administrator verification.
                </p>
            <?php elseif ($status_pembayaran === 'Paid'): ?>
                <p>
                    Your payment has been verified.
                    Your booking is confirmed.
                </p>
            <?php elseif ($status_pembayaran === 'Rejected'): ?>
                <p>
                    Your payment was rejected.
                    Please contact the museum administrator.
                </p>
            <?php endif; ?>
        </div>

        <div class="confirmation-card">
            <h3>Booking Information</h3>

            <div class="confirmation-row">
                <span>Booking Number</span>
                <strong>
                    <?= aman($nomor_booking); ?>
                </strong>
            </div>

            <div class="confirmation-row">
                <span>Visitor Name</span>
                <strong>
                    <?= aman($booking['nama_pengunjung']); ?>
                </strong>
            </div>

            <div class="confirmation-row">
                <span>Email</span>
                <strong>
                    <?= aman($booking['email']); ?>
                </strong>
            </div>

            <div class="confirmation-row">
                <span>Visit Date</span>
                <strong>
                    <?= aman($tanggal_tampil); ?>
                </strong>
            </div>

            <div class="confirmation-row">
                <span>Visit Time</span>
                <strong>
                    <?= aman($waktu_tampil); ?>
                </strong>
            </div>

            <div class="confirmation-row">
                <span>Ticket</span>
                <strong>
                    <?= aman($jenis_tiket_tampil); ?>
                    ×
                    <?= aman($booking['jumlah_tiket']); ?>
                </strong>
            </div>

            <div class="confirmation-row">
                <span>Audio Guide</span>
                <strong>
                    <?= $booking['audio_guide'] ? 'Yes' : 'No'; ?>
                </strong>
            </div>

            <div class="confirmation-row">
                <span>Newsletter</span>
                <strong>
                    <?= $booking['newsletter'] ? 'Yes' : 'No'; ?>
                </strong>
            </div>

            <div class="confirmation-row">
                <span>Total (EUR)</span>
                <strong>
                    €<?= aman($total_euro_tampil); ?>
                </strong>
            </div>

            <div class="confirmation-total">
                <span>Total Payment (IDR)</span>
                <strong>
                    Rp<?= aman($total_rupiah_tampil); ?>
                </strong>
            </div>
        </div>

        <div class="confirmation-note">
            <h3>Important Information</h3>

            <p>
                Your booking is currently recorded in our system.
                Please note that your booking will not be confirmed
                until the payment has been completed and verified
                by the museum administrator.
            </p>

            <p>
                Please keep your booking number for future reference.
            </p>
        </div>

        <div class="confirmation-buttons">
            <?php if (
                $status_pembayaran === 'Belum Dibayar' ||
                $status_pembayaran === 'Rejected'
            ): ?>
                <a href="payment.php?id=<?= (int) $booking['id_booking']; ?>">
                    Continue to Payment
                </a>
            <?php elseif ($status_pembayaran === 'Menunggu Verifikasi'): ?>
                <a href="payment.php?id=<?= (int) $booking['id_booking']; ?>">
                    View Payment
                </a>
            <?php endif; ?>

            <a href="<?= aman($base_url); ?>/index.php">
                Back to Home
            </a>
        </div>
    </main>
</div>
