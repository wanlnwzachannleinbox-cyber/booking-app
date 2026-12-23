<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/data.php';

function escapeText($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$statuses = ['รอยืนยัน', 'ยืนยัน', 'ยกเลิก'];
$message = '';
$error = '';
$edit = null;
try {
    $pdo = database();
    $options = bookingOptions($pdo);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        if ($action === 'delete' && $id) {
            $message = deleteBooking($pdo, $id) ? 'ลบการจองแล้ว' : 'ลบได้เฉพาะรายการที่ยกเลิก';
        } elseif ($action === 'create' || ($action === 'update' && $id)) {
            $data = [
                'customer_id' => filter_var($_POST['customer_id'] ?? null, FILTER_VALIDATE_INT),
                'table_id' => filter_var($_POST['table_id'] ?? null, FILTER_VALIDATE_INT),
                'booking_date' => $_POST['booking_date'] ?? '',
                'booking_time' => $_POST['booking_time'] ?? '',
                'status' => $_POST['status'] ?? ''
            ];
            $date = DateTime::createFromFormat('!Y-m-d', $data['booking_date']);
            $customerIds = array_column($options['customers'], 'id');
            $tableIds = array_column($options['tables'], 'id');
            if (!$date || $date->format('Y-m-d') !== $data['booking_date']
                || !preg_match('/^([01]\\d|2[0-3]):[0-5]\\d$/', $data['booking_time'])
                || !in_array($data['status'], $statuses, true)
                || !in_array($data['customer_id'], $customerIds)
                || !in_array($data['table_id'], $tableIds)) {
                $error = 'กรุณากรอกข้อมูลให้ครบและถูกต้อง';
            } else {
                $action === 'create' ? createBooking($pdo, $data) : updateBooking($pdo, $id, $data);
                $message = $action === 'create' ? 'เพิ่มการจองแล้ว' : 'แก้ไขการจองแล้ว';
            }
        } else {
            $error = 'ไม่พบรายการที่ต้องการ';
        }
    }
    $editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT);
    if ($editId) {
        $edit = getBooking($pdo, $editId);
    }
    $keyword = trim($_GET['q'] ?? '');
    $dateFilter = $_GET['date'] ?? '';
    $statusFilter = $_GET['status'] ?? '';
    $bookings = listBookings($pdo, $keyword, $dateFilter, $statusFilter);
} catch (PDOException $exception) {
    http_response_code(500);
    $error = 'ไม่สามารถเชื่อมต่อหรืออ่านฐานข้อมูลได้ กรุณาตรวจสอบการตั้งค่า';
}
?>
<!doctype html>
<html lang="th">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>จัดการการจองโต๊ะ</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header><small>ใบงานที่ 5.1</small><h1>จัดการการจองโต๊ะ</h1></header>
<main>
<?php if ($message): ?><p class="notice"><?= escapeText($message) ?></p><?php endif; ?>
<?php if ($error): ?><p class="error"><?= escapeText($error) ?></p><?php endif; ?>
<?php if (isset($bookings)): ?>
<section>
  <h2><?= $edit ? 'แก้ไขการจอง' : 'เพิ่มการจอง' ?></h2>
  <form method="post" class="grid">
    <input type="hidden" name="action" value="<?= $edit ? 'update' : 'create' ?>">
    <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><?php endif; ?>
    <label>ลูกค้า<select name="customer_id" required>
      <?php foreach ($options['customers'] as $customer): ?>
      <option value="<?= (int)$customer['id'] ?>" <?= ($edit['customer_id'] ?? '') == $customer['id'] ? 'selected' : '' ?>><?= escapeText($customer['name']) ?></option>
      <?php endforeach; ?>
    </select></label>
    <label>โต๊ะ<select name="table_id" required>
      <?php foreach ($options['tables'] as $table): ?>
      <option value="<?= (int)$table['id'] ?>" <?= ($edit['table_id'] ?? '') == $table['id'] ? 'selected' : '' ?>>โต๊ะ <?= (int)$table['table_number'] ?></option>
      <?php endforeach; ?>
    </select></label>
    <label>วันที่<input type="date" name="booking_date" required value="<?= escapeText($edit['booking_date'] ?? date('Y-m-d')) ?>"></label>
    <label>เวลา<input type="time" name="booking_time" required value="<?= escapeText(substr($edit['booking_time'] ?? '10:00', 0, 5)) ?>"></label>
    <label>สถานะ<select name="status">
      <?php foreach ($statuses as $status): ?>
      <option <?= ($edit['status'] ?? '') === $status ? 'selected' : '' ?>><?= escapeText($status) ?></option>
      <?php endforeach; ?>
    </select></label>
    <div class="actions"><button><?= $edit ? 'บันทึกการแก้ไข' : 'เพิ่มรายการ' ?></button>
    <?php if ($edit): ?><a href="index.php">ยกเลิก</a><?php endif; ?></div>
  </form>
</section>
<section>
  <h2>รายการจอง</h2>
  <form method="get" class="grid">
    <label>ชื่อลูกค้า<input name="q" value="<?= escapeText($keyword) ?>" placeholder="ค้นหาชื่อ"></label>
    <label>วันที่<input type="date" name="date" value="<?= escapeText($dateFilter) ?>"></label>
    <label>สถานะ<select name="status"><option value="">ทั้งหมด</option>
      <?php foreach ($statuses as $status): ?>
      <option <?= $statusFilter === $status ? 'selected' : '' ?>><?= escapeText($status) ?></option>
      <?php endforeach; ?>
    </select></label>
    <div class="actions"><button>ค้นหา</button><a href="index.php">ล้างตัวกรอง</a></div>
  </form>
  <div class="table-wrap"><table>
    <thead><tr><th>รหัส</th><th>ลูกค้า</th><th>โต๊ะ</th><th>วันที่ / เวลา</th><th>สถานะ</th><th>จัดการ</th></tr></thead>
    <tbody>
    <?php foreach ($bookings as $booking): ?>
    <tr>
      <td><?= (int)$booking['id'] ?></td><td><?= escapeText($booking['customer_name']) ?></td>
      <td><?= (int)$booking['table_number'] ?></td>
      <td><?= escapeText($booking['booking_date'] . ' ' . substr($booking['booking_time'], 0, 5)) ?></td>
      <td><?= escapeText($booking['status']) ?></td>
      <td><a href="?edit=<?= (int)$booking['id'] ?>">แก้ไข</a>
      <?php if ($booking['status'] === 'ยกเลิก'): ?>
        <form method="post" class="inline" onsubmit="return confirm('ยืนยันการลบรายการนี้?')">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= (int)$booking['id'] ?>">
          <button class="delete">ลบ</button>
        </form>
      <?php endif; ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$bookings): ?><tr><td colspan="6">ไม่พบรายการ</td></tr><?php endif; ?>
    </tbody>
  </table></div>
</section>
<?php endif; ?>
</main>
</body>
</html>
