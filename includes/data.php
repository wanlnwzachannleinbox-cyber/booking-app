<?php
function listBookings(PDO $pdo, string $keyword = '', string $date = '', string $status = ''): array
{
    $sql = 'SELECT b.*, c.name AS customer_name, t.table_number
            FROM bookings b
            JOIN customers c ON c.id = b.customer_id
            JOIN dining_tables t ON t.id = b.table_id
            WHERE 1 = 1';
    $params = [];
    if ($keyword !== '') {
        $sql .= ' AND c.name LIKE :keyword';
        $params['keyword'] = '%' . $keyword . '%';
    }
    if ($date !== '') {
        $sql .= ' AND b.booking_date = :date';
        $params['date'] = $date;
    }
    if ($status !== '') {
        $sql .= ' AND b.status = :status';
        $params['status'] = $status;
    }
    $stmt = $pdo->prepare($sql . ' ORDER BY b.booking_date, b.booking_time, b.id');
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getBooking(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM bookings WHERE id = :id');
    $stmt->execute(['id' => $id]);
    return $stmt->fetch() ?: null;
}

function createBooking(PDO $pdo, array $data): bool
{
    $stmt = $pdo->prepare('INSERT INTO bookings
        (customer_id, table_id, booking_date, booking_time, status)
        VALUES (:customer_id, :table_id, :booking_date, :booking_time, :status)');
    return $stmt->execute($data);
}

function updateBooking(PDO $pdo, int $id, array $data): bool
{
    $stmt = $pdo->prepare('UPDATE bookings SET customer_id = :customer_id,
        table_id = :table_id, booking_date = :booking_date,
        booking_time = :booking_time, status = :status WHERE id = :id');
    return $stmt->execute($data + ['id' => $id]);
}

function deleteBooking(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare('DELETE FROM bookings WHERE id = :id AND status = :status');
    $stmt->execute(['id' => $id, 'status' => 'ยกเลิก']);
    return $stmt->rowCount() > 0;
}

function countBookingsByDate(PDO $pdo, string $date): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM bookings WHERE booking_date = :date');
    $stmt->execute(['date' => $date]);
    return (int) $stmt->fetchColumn();
}

function searchMenus(PDO $pdo, string $keyword): array
{
    $stmt = $pdo->prepare('SELECT * FROM menus WHERE name LIKE :keyword ORDER BY name');
    $stmt->execute(['keyword' => '%' . $keyword . '%']);
    return $stmt->fetchAll();
}

function bookingOptions(PDO $pdo): array
{
    return [
        'customers' => $pdo->query('SELECT id, name FROM customers ORDER BY name')->fetchAll(),
        'tables' => $pdo->query('SELECT id, table_number FROM dining_tables ORDER BY table_number')->fetchAll()
    ];
}
