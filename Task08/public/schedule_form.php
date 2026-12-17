<?php
require __DIR__ . '/db.php';

$message = '';
$error = '';
$masters = $pdo->query("SELECT id, full_name FROM employees WHERE position='master' ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $shiftDate = $_POST['shift_date'] ?? '';
    $startTime = $_POST['start_time'] ?? '';
    $endTime = $_POST['end_time'] ?? '';

    if (!$employeeId || !$shiftDate || !$startTime || !$endTime) {
        $error = 'Заполните все поля.';
    } elseif ($endTime <= $startTime) {
        $error = 'Время окончания должно быть больше времени начала.';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO shifts (employee_id, shift_date, start_time, end_time)
                VALUES (:eid, :sdate, :stime, :etime)
            ");
            $stmt->execute([
                ':eid' => $employeeId,
                ':sdate' => $shiftDate,
                ':stime' => $startTime,
                ':etime' => $endTime
            ]);
            $message = 'Смена успешно добавлена.';
        } catch (PDOException $e) {
            $error = 'Ошибка БД: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>График работы мастера</title>
    <style>
        body { font-family: sans-serif; margin: 30px; }
        label { display: block; margin: 10px 0 4px; }
        select, input { padding: 6px; width: 300px; }
        .msg { color: green; font-weight: bold; }
        .err { color: red; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Добавить график работы мастера</h1>
    <p><a href="index.php">← На главную</a></p>

    <?php if ($message): ?><p class="msg"><?= htmlspecialchars($message) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="err"><?= htmlspecialchars($error) ?></p><?php endif; ?>

    <form method="post">
        <label>Мастер:</label>
        <select name="employee_id" required>
            <option value="">— выберите мастера —</option>
            <?php foreach ($masters as $m): ?>
                <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['full_name']) ?></option>
            <?php endforeach; ?>
        </select>

        <label>Дата смены:</label>
        <input type="date" name="shift_date" required>

        <label>Время начала:</label>
        <input type="time" name="start_time" required>

        <label>Время окончания:</label>
        <input type="time" name="end_time" required>

        <br><br>
        <button type="submit">Сохранить смену</button>
    </form>
</body>
</html>