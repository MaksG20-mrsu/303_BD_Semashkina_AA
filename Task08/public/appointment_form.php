<?php
require __DIR__ . '/db.php';

$message = '';
$error = '';

$services = $pdo->query("SELECT id, title, duration_minutes FROM services ORDER BY title")->fetchAll(PDO::FETCH_ASSOC);

$links = $pdo->query("
    SELECT es.employee_id, es.service_id, e.full_name
    FROM employee_services es
    JOIN employees e ON e.id = es.employee_id
    WHERE e.position = 'master' AND e.is_active = 1
")->fetchAll(PDO::FETCH_ASSOC);

$mastersByService = [];
foreach ($links as $row) {
    $mastersByService[$row['service_id']][] = [
        'id' => (int)$row['employee_id'],
        'name' => $row['full_name']
    ];
}

$shifts = $pdo->query("
    SELECT employee_id, shift_date, start_time, end_time
    FROM shifts
    WHERE shift_date >= DATE('now')
    ORDER BY shift_date, start_time
")->fetchAll(PDO::FETCH_ASSOC);

$busy = $pdo->query("
    SELECT employee_id, start_datetime, end_datetime
    FROM appointments
    WHERE status IN ('scheduled', 'completed')
")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $serviceId = (int)($_POST['service_id'] ?? 0);
    $masterId = (int)($_POST['employee_id'] ?? 0);
    $clientName = trim($_POST['client_name'] ?? '');
    $clientPhone = trim($_POST['client_phone'] ?? '');
    $startDt = $_POST['start_datetime'] ?? '';

    if (!$serviceId || !$masterId || $clientName === '' || $clientPhone === '' || !$startDt) {
        $error = 'Заполните все поля.';
    } else {
        try {
            $chk = $pdo->prepare("SELECT 1 FROM employee_services WHERE employee_id=:e AND service_id=:s");
            $chk->execute([':e' => $masterId, ':s' => $serviceId]);
            if (!$chk->fetchColumn()) {
                throw new Exception('Выбранный мастер не оказывает эту услугу.');
            }

            $pdo->beginTransaction();

            $stmtClient = $pdo->prepare("SELECT id FROM clients WHERE phone = :phone");
            $stmtClient->execute([':phone' => $clientPhone]);
            $clientId = $stmtClient->fetchColumn();
            if (!$clientId) {
                $insClient = $pdo->prepare("INSERT INTO clients (full_name, phone) VALUES (:n, :p)");
                $insClient->execute([':n' => $clientName, ':p' => $clientPhone]);
                $clientId = $pdo->lastInsertId();
            }

            $durStmt = $pdo->prepare("SELECT duration_minutes, price FROM services WHERE id=:id");
            $durStmt->execute([':id' => $serviceId]);
            $serv = $durStmt->fetch(PDO::FETCH_ASSOC);
            $duration = (int)$serv['duration_minutes'];
            $price = (float)$serv['price'];

            $startObj = new DateTime($startDt);
            $endObj = clone $startObj;
            $endObj->modify("+$duration minutes");

            $insApp = $pdo->prepare("
                INSERT INTO appointments (client_id, employee_id, start_datetime, end_datetime, status, total_amount)
                VALUES (:cid, :eid, :start, :end, 'scheduled', :total)
            ");
            $insApp->execute([
                ':cid' => $clientId,
                ':eid' => $masterId,
                ':start' => $startObj->format('Y-m-d H:i:s'),
                ':end' => $endObj->format('Y-m-d H:i:s'),
                ':total' => $price
            ]);
            $appId = $pdo->lastInsertId();

            $insLink = $pdo->prepare("
                INSERT INTO appointment_services (appointment_id, service_id, quantity, price_at_moment)
                VALUES (:aid, :sid, 1, :price)
            ");
            $insLink->execute([':aid' => $appId, ':sid' => $serviceId, ':price' => $price]);

            $pdo->commit();
            $message = 'Запись успешно создана (ID: ' . $appId . ').';
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = 'Ошибка: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Предварительная запись</title>
    <style>
        body { font-family: sans-serif; margin: 30px; }
        label { display: block; margin: 10px 0 4px; }
        select, input { padding: 6px; width: 300px; }
        .msg { color: green; font-weight: bold; }
        .err { color: red; font-weight: bold; }
    </style>
</head>
<body>
    <h1>Предварительная запись к мастеру</h1>
    <p><a href="index.php">← На главную</a></p>

    <?php if ($message): ?><p class="msg"><?= htmlspecialchars($message) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="err"><?= htmlspecialchars($error) ?></p><?php endif; ?>

    <form method="post" id="appForm">
        <label>Услуга:</label>
        <select name="service_id" id="service_id" required>
            <option value="">— выберите услугу —</option>
            <?php foreach ($services as $s): ?>
                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['title']) ?> (<?= $s['duration_minutes'] ?> мин)</option>
            <?php endforeach; ?>
        </select>

        <label>Мастер (только оказывающие эту услугу):</label>
        <select name="employee_id" id="employee_id" required>
            <option value="">— сначала выберите услугу —</option>
        </select>

        <label>Доступное время:</label>
        <select name="start_datetime" id="start_datetime" required>
            <option value="">— сначала выберите мастера —</option>
        </select>

        <label>Ваше ФИО:</label>
        <input type="text" name="client_name" required>

        <label>Телефон:</label>
        <input type="text" name="client_phone" required>

        <br><br>
        <button type="submit">Записаться</button>
    </form>

    <script>
        const mastersByService = <?= json_encode($mastersByService, JSON_UNESCAPED_UNICODE) ?>;
        const shifts = <?= json_encode($shifts, JSON_UNESCAPED_UNICODE) ?>;
        const busy = <?= json_encode($busy, JSON_UNESCAPED_UNICODE) ?>;

        const serviceSelect = document.getElementById('service_id');
        const masterSelect = document.getElementById('employee_id');
        const timeSelect = document.getElementById('start_datetime');

        serviceSelect.addEventListener('change', () => {
            const sid = serviceSelect.value;
            masterSelect.innerHTML = '<option value="">— выберите мастера —</option>';
            timeSelect.innerHTML = '<option value="">— сначала выберите мастера —</option>';

            if (sid && mastersByService[sid]) {
                mastersByService[sid].forEach(m => {
                    const opt = document.createElement('option');
                    opt.value = m.id;
                    opt.textContent = m.name;
                    masterSelect.appendChild(opt);
                });
            }
        });

        masterSelect.addEventListener('change', () => {
            const eid = masterSelect.value;
            timeSelect.innerHTML = '<option value="">— выберите время —</option>';
            if (!eid) return;

            const masterShifts = shifts.filter(s => s.employee_id == eid);
            masterShifts.forEach(s => {
                const start = s.start_time.slice(0, 5);
                const end = s.end_time.slice(0, 5);
                let [sh, sm] = start.split(':').map(Number);
                let [eh, em] = end.split(':').map(Number);

                for (let h = sh; h < eh; h++) {
                    const slot = s.shift_date + ' ' + String(h).padStart(2, '0') + ':00:00';
                    const opt = document.createElement('option');
                    opt.value = slot;
                    opt.textContent = slot;
                    timeSelect.appendChild(opt);
                }
            });
        });
    </script>
</body>
</html>