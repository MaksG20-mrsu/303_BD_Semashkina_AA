<?php
require __DIR__ . '/db.php';

$message = '';
$error = '';
$services = $pdo->query("SELECT id, title FROM services ORDER BY title")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $percent = (int)($_POST['salary_percent'] ?? 30);
    $serviceIds = $_POST['services'] ?? [];

    if ($fullName === '') {
        $error = 'Введите ФИО мастера.';
    } elseif ($percent < 0 || $percent > 100) {
        $error = 'Процент должен быть от 0 до 100.';
    } elseif (empty($serviceIds)) {
        $error = 'Выберите хотя бы одну услугу.';
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("
                INSERT INTO employees (full_name, phone, position, salary_percent, hire_date, is_active)
                VALUES (:full_name, :phone, 'master', :percent, CURRENT_DATE, 1)
            ");
            $stmt->execute([
                ':full_name' => $fullName,
                ':phone' => $phone !== '' ? $phone : null,
                ':percent' => $percent
            ]);
            $empId = $pdo->lastInsertId();

            $stmtLink = $pdo->prepare("INSERT INTO employee_services (employee_id, service_id) VALUES (:eid, :sid)");
            foreach ($serviceIds as $sid) {
                $stmtLink->execute([':eid' => $empId, ':sid' => (int)$sid]);
            }
            $pdo->commit();
            $message = 'Мастер успешно добавлен (ID: ' . $empId . ').';
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Ошибка БД: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Добавить мастера</title>
    <style>
        body { font-family: sans-serif; margin: 30px; }
        label { display: block; margin: 10px 0 4px; }
        input[type=text], input[type=number] { padding: 6px; width: 300px; }
        .services label { display: inline-block; margin-right: 15px; }
        .msg { color: green; font-weight: bold; }
        .err { color: red; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Добавить мастера</h1>
    <p><a href="index.php">← На главную</a></p>

    <?php if ($message): ?><p class="msg"><?= htmlspecialchars($message) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="err"><?= htmlspecialchars($error) ?></p><?php endif; ?>

    <form method="post">
        <label>ФИО мастера:</label>
        <input type="text" name="full_name" required>

        <label>Телефон:</label>
        <input type="text" name="phone">

        <label>Процент от выручки (0–100):</label>
        <input type="number" name="salary_percent" value="30" min="0" max="100">

        <label>Услуги, которые он может выполнять:</label>
        <div class="services">
            <?php foreach ($services as $s): ?>
                <label>
                    <input type="checkbox" name="services[]" value="<?= $s['id'] ?>">
                    <?= htmlspecialchars($s['title']) ?>
                </label>
            <?php endforeach; ?>
        </div>

        <br>
        <button type="submit">Сохранить</button>
    </form>
</body>
</html>