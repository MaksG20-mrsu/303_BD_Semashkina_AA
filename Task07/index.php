<?php
try {
    // Подключение к базе данных
    $pdo = new PDO('sqlite:' . __DIR__ . '/sto.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Получение списка мастеров
    $mastersQuery = $pdo->query("
        SELECT id, name
        FROM employees
        WHERE position = 'Мастер'
        ORDER BY name
    ");

    $masters = $mastersQuery->fetchAll(PDO::FETCH_ASSOC);

    // Получение выбранного номера мастера
    $masterId = $_GET['master_id'] ?? '';

    if ($masterId !== '') {
        $validIds = array_column($masters, 'id');

        if (!ctype_digit($masterId) ||
            !in_array((int)$masterId, $validIds, true)) {
            $error = 'Выбранного мастера не существует.';
            $masterId = '';
        }
    }

    // Формирование запроса
    $sql = "
        SELECT
            e.id AS master_id,
            e.name AS master_name,
            w.work_date,
            s.name AS service_name,
            w.revenue
        FROM work_records w
        JOIN employees e ON w.employee_id = e.id
        JOIN services s ON w.service_id = s.id
    ";

    if ($masterId !== '') {
        $sql .= " WHERE e.id = :master_id";
    }

    $sql .= " ORDER BY e.name, w.work_date, w.work_time";

    // Выполнение запроса
    $statement = $pdo->prepare($sql);

    if ($masterId !== '') {
        $statement->bindValue(
            ':master_id',
            (int)$masterId,
            PDO::PARAM_INT
        );
    }

    $statement->execute();

    $records = $statement->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error = 'Ошибка подключения к базе данных.';
    $masters = [];
    $records = [];
}

// Функция защиты от XSS
function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Список оказанных услуг СТО</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #333; padding: 8px 12px; text-align: left; }
        th { background: #eee; }
        .error { color: red; }
        form { margin-bottom: 20px; }
        label { margin-right: 10px; }
    </style>
</head>
<body>

<h1>Список оказанных услуг СТО</h1>

<form method="get" action="index.php">
    <label for="master_id">Выберите мастера:</label>
    <select name="master_id" id="master_id" onchange="this.form.submit()">
        <option value="">Все мастера</option>
        <?php foreach ($masters as $master): ?>
            <option value="<?= escape($master['id']) ?>"
                <?= ((string)$master['id'] === (string)$masterId) ? 'selected' : '' ?>>
                <?= escape($master['id']) ?> - <?= escape($master['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <noscript><button type="submit">Показать</button></noscript>
</form>

<?php if (!empty($error)): ?>
    <p class="error"><?= escape($error) ?></p>
<?php endif; ?>

<?php if (count($records) > 0): ?>
    <table>
        <thead>
            <tr>
                <th>Номер мастера</th>
                <th>ФИО</th>
                <th>Дата работы</th>
                <th>Услуга</th>
                <th>Стоимость</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($records as $record): ?>
                <tr>
                    <td><?= escape($record['master_id']) ?></td>
                    <td><?= escape($record['master_name']) ?></td>
                    <td><?= escape($record['work_date']) ?></td>
                    <td><?= escape($record['service_name']) ?></td>
                    <td><?= escape(number_format($record['revenue'], 2, ',', ' ')) ?> руб.</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php else: ?>
    <p>Оказанных услуг не найдено.</p>
<?php endif; ?>

</body>
</html>