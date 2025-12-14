<?php
// === НАСТРОЙКИ БАЗЫ ДАННЫХ ===
$host = 'localhost';
$db   = 'bottled_water_control';
$user = 'root'; // ← ЗАМЕНИ НА СВОЙ
$pass = '';     // ← ЗАМЕНИ НА СВОЙ
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("❌ Ошибка подключения к БД: " . htmlspecialchars($e->getMessage()));
}

// === 1. ИСТОЧНИКИ С ИСТЁКШИМ САНЗАКЛЮЧЕНИЕМ ===
$expired_sources = $pdo->query("
    SELECT name, sanitary_conclusion_number, sanitary_conclusion_valid_until 
    FROM water_sources 
    WHERE sanitary_conclusion_valid_until < CURDATE()
")->fetchAll();

// === 2. ПРОБЫ, ОДОБРЕННЫЕ ДЛЯ ОЧИСТКИ, НО НЕ ОБРАБОТАННЫЕ ===
$pending_treatments = $pdo->query("
    SELECT r.id, r.sampled_at, ws.name AS source_name
    FROM raw_water_tests r
    JOIN water_sources ws ON r.source_id = ws.id
    WHERE r.is_approved_for_treatment = 1
    AND r.id NOT IN (SELECT raw_test_id FROM water_treatments)
    ORDER BY r.sampled_at DESC
")->fetchAll();

// === 3. ОЧИСТКИ БЕЗ ЛАБОРАТОРНОГО АНАЛИЗА ===
$pending_analyses = $pdo->query("
    SELECT t.id, t.started_at, ws.name AS source_name
    FROM water_treatments t
    JOIN raw_water_tests r ON t.raw_test_id = r.id
    JOIN water_sources ws ON r.source_id = ws.id
    WHERE t.id NOT IN (SELECT treatment_id FROM treated_water_tests)
    ORDER BY t.started_at DESC
")->fetchAll();

// === 4. ГОДНЫЕ АНАЛИЗЫ БЕЗ ПАРТИИ ===
$pending_batches = $pdo->query("
    SELECT tw.id, tw.tested_at, ws.name AS source_name
    FROM treated_water_tests tw
    JOIN water_treatments t ON tw.treatment_id = t.id
    JOIN raw_water_tests r ON t.raw_test_id = r.id
    JOIN water_sources ws ON r.source_id = ws.id
    WHERE tw.is_compliant = 1
    AND tw.id NOT IN (SELECT treated_test_id FROM batches)
    ORDER BY tw.tested_at DESC
")->fetchAll();

// === 5. ПАРТИИ, ГОТОВЫЕ К ОТГРУЗКЕ ===
$ready_batches = $pdo->query("
    SELECT b.id, b.batch_number, b.bottling_datetime, wb.name AS brand, 
           bt.volume_l, bt.material, b.total_bottles
    FROM batches b
    JOIN water_brands wb ON b.brand_id = wb.id
    JOIN bottle_types bt ON b.bottle_type_id = bt.id
    WHERE b.status = 'Годна к реализации'
    ORDER BY b.bottling_datetime DESC
")->fetchAll();

// === 6. ПОСЛЕДНИЕ 5 ОТГРУЗОК ===
$recent_shipments = $pdo->query("
    SELECT s.waybill_number, c.name AS client, s.bottles_shipped, 
           s.shipment_date, b.batch_number
    FROM shipments s
    JOIN batches b ON s.batch_id = b.id
    JOIN clients c ON s.client_id = c.id
    ORDER BY s.shipment_date DESC
    LIMIT 5
")->fetchAll();

// === ОПРЕДЕЛЕНИЕ СТАТУСА И РЕКОМЕНДАЦИИ ===
$alerts = [];

if ($expired_sources) {
    $alerts[] = [
        'type' => 'danger',
        'title' => 'Истёк срок санитарного заключения',
        'message' => 'У ' . count($expired_sources) . ' источников истёк срок действия санитарно-эпидемиологического заключения. Розлив запрещён до обновления документов.',
        'action_url' => 'sources.php',
        'action_label' => 'Проверить источники'
    ];
} elseif ($pending_treatments) {
    $alerts[] = [
        'type' => 'warning',
        'title' => 'Требуется очистка воды',
        'message' => 'Есть ' . count($pending_treatments) . ' проб воды, одобренных для очистки, но очистка ещё не начата.',
        'action_url' => 'treatment.php?raw_test_id=' . $pending_treatments[0]['id'],
        'action_label' => 'Начать очистку'
    ];
} elseif ($pending_analyses) {
    $alerts[] = [
        'type' => 'warning',
        'title' => 'Требуется лабораторный контроль',
        'message' => 'Есть ' . count($pending_analyses) . ' очисток, которые не прошли контрольный анализ. Без анализа розлив запрещён.',
        'action_url' => 'quality_control.php?treatment_id=' . $pending_analyses[0]['id'],
        'action_label' => 'Провести анализ'
    ];
} elseif ($pending_batches) {
    $alerts[] = [
        'type' => 'info',
        'title' => 'Можно зарегистрировать партию',
        'message' => 'Есть ' . count($pending_batches) . ' анализов, прошедших контроль. Вода готова к розливу.',
        'action_url' => 'batches.php?treated_test_id=' . $pending_batches[0]['id'],
        'action_label' => 'Зарегистрировать партию'
    ];
} elseif ($ready_batches) {
    $alerts[] = [
        'type' => 'success',
        'title' => 'Готовы к отгрузке',
        'message' => 'Есть ' . count($ready_batches) . ' партий, готовых к отправке клиенту.',
        'action_url' => 'shipments.php',
        'action_label' => 'Оформить отгрузку'
    ];
} else {
    $alerts[] = [
        'type' => 'info',
        'title' => 'Производство в норме',
        'message' => 'Все процессы завершены. Можно начать новый цикл производства.',
        'action_url' => 'raw_analysis.php',
        'action_label' => 'Начать предварительный анализ'
    ];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AquaTrack — Главная</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --bg: #0c1a2d;
            --card-bg: #1a3a5a;
            --header-bg: rgba(12, 26, 45, 0.95);
            --text: #e0f0ff;
            --text-secondary: #a0c4e0;
            --accent: #4fc3f7;
            --accent-dark: #0288d1;
            --success: #81c784;
            --warning: #ffb300;
            --danger: #f44336;
            --border: #2a4a6d;
            --shadow: 0 6px 20px rgba(0, 0, 0, 0.4);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: var(--bg);
            color: var(--text);
            line-height: 1.6;
            min-height: 100vh;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        nav {
            background: var(--header-bg);
            padding: 14px 0;
            position: sticky;
            top: 0;
            z-index: 100;
            border-bottom: 1px solid var(--border);
        }
        .nav-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo {
            font-size: 26px;
            font-weight: 700;
            color: var(--accent);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .nav-links {
            display: flex;
            list-style: none;
            gap: 20px;
        }
        .nav-links a {
            color: var(--text-secondary);
            text-decoration: none;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.2s;
        }
        .nav-links a:hover, .nav-links a.active {
            background: rgba(79, 195, 247, 0.15);
            color: var(--accent);
        }
        header {
            text-align: center;
            padding: 30px 0 20px;
        }
        h1 {
            font-size: 32px;
            font-weight: 800;
            margin-bottom: 10px;
            background: linear-gradient(to right, #ffffff, var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .subtitle {
            color: var(--text-secondary);
            font-size: 18px;
        }

        /* Алерт */
        .alert {
            padding: 24px;
            border-radius: 16px;
            margin-bottom: 30px;
            display: flex;
            gap: 24px;
            align-items: flex-start;
            position: relative;
            overflow: hidden;
        }
        .alert::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: 4px;
        }
        .alert-success { background: rgba(129, 199, 132, 0.15); --color: var(--success); }
        .alert-warning { background: rgba(255, 179, 0, 0.15); --color: var(--warning); }
        .alert-danger { background: rgba(244, 67, 54, 0.15); --color: var(--danger); }
        .alert-info { background: rgba(79, 195, 247, 0.15); --color: var(--accent); }
        .alert::before { background: var(--color); }

        .alert-icon {
            font-size: 28px;
            color: var(--color);
            margin-top: 4px;
        }
        .alert-content {
            flex: 1;
        }
        .alert-title {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 8px;
            color: var(--color);
        }
        .alert-message {
            color: var(--text);
            margin-bottom: 16px;
            line-height: 1.6;
        }
        .btn {
            background: var(--accent-dark);
            color: white;
            border: none;
            padding: 10px 24px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            font-size: 16px;
            transition: opacity 0.2s;
        }
        .btn:hover { opacity: 0.9; }

        /* Блоки */
        .section {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 24px;
            margin-bottom: 28px;
            border: 1px solid var(--border);
            box-shadow: var(--shadow);
        }
        .section-title {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 20px;
            color: var(--accent);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid var(--border);
        }
        th {
            color: var(--text-secondary);
            font-weight: 600;
        }
        tr:last-child td {
            border-bottom: none;
        }
        .empty {
            text-align: center;
            color: var(--text-secondary);
            padding: 20px;
            font-style: italic;
        }
        footer {
            text-align: center;
            color: var(--text-secondary);
            font-size: 15px;
            padding: 30px 0 20px;
            border-top: 1px solid var(--border);
            margin-top: 20px;
        }
        @media (max-width: 768px) {
            .nav-links { display: none; }
            .alert { flex-direction: column; gap: 16px; }
            h1 { font-size: 26px; }
        }
    </style>
</head>
<body>
    <nav>
        <div class="container nav-content">
            <div class="logo">
                <i class="fas fa-droplet"></i> AquaTrack
            </div>
            <ul class="nav-links">
                <li><a href="index.php" class="active">Главная</a></li>
                <li><a href="production.php">Производство</a></li>
                <li><a href="shipments.php">Отгрузки</a></li>
                <li><a href="archive.php">Архив</a></li>
                <li><a href="reports.php">Отчёты</a></li>
            </ul>
        </div>
    </nav>

    <div class="container">
        <header>
            <h1>Система контроля производства питьевой воды</h1>
            <div class="subtitle">Республика Беларусь • Соответствие СТБ 1575-2013 и ТР ТС 021/2011</div>
        </header>

        <!-- Рекомендация / Алерт -->
        <?php $alert = $alerts[0]; ?>
        <div class="alert alert-<?= $alert['type'] ?>">
            <div class="alert-icon">
                <i class="fas <?= 
                    $alert['type'] === 'success' ? 'fa-check-circle' : 
                    ($alert['type'] === 'danger' ? 'fa-exclamation-triangle' : 
                    ($alert['type'] === 'warning' ? 'fa-exclamation-circle' : 'fa-info-circle'))
                ?>"></i>
            </div>
            <div class="alert-content">
                <div class="alert-title"><?= htmlspecialchars($alert['title']) ?></div>
                <div class="alert-message"><?= htmlspecialchars($alert['message']) ?></div>
                <a href="<?= htmlspecialchars($alert['action_url']) ?>" class="btn">
                    <i class="fas fa-arrow-right"></i> <?= htmlspecialchars($alert['action_label']) ?>
                </a>
            </div>
        </div>

        <!-- Готовые партии -->
        <?php if ($ready_batches): ?>
        <div class="section">
            <div class="section-title">
                <i class="fas fa-box-open"></i> Партии, готовые к отгрузке
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Номер партии</th>
                        <th>Марка</th>
                        <th>Тара</th>
                        <th>Дата розлива</th>
                        <th>Бутылок</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ready_batches as $b): ?>
                    <tr>
                        <td><?= htmlspecialchars($b['batch_number']) ?></td>
                        <td><?= htmlspecialchars($b['brand']) ?></td>
                        <td><?= htmlspecialchars($b['volume_l']) ?> л (<?= htmlspecialchars($b['material']) ?>)</td>
                        <td><?= date('d.m.Y', strtotime($b['bottling_datetime'])) ?></td>
                        <td><?= number_format($b['total_bottles'], 0, ' ', ' ') ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <!-- Последние отгрузки -->
        <div class="section">
            <div class="section-title">
                <i class="fas fa-truck"></i> Последние отгрузки
            </div>
            <?php if ($recent_shipments): ?>
            <table>
                <thead>
                    <tr>
                        <th>Партия</th>
                        <th>Клиент</th>
                        <th>Бутылок</th>
                        <th>Дата</th>
                        <th>ТТН</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_shipments as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['batch_number']) ?></td>
                        <td><?= htmlspecialchars($s['client']) ?></td>
                        <td><?= number_format($s['bottles_shipped'], 0, ' ', ' ') ?></td>
                        <td><?= date('d.m.Y', strtotime($s['shipment_date'])) ?></td>
                        <td><?= htmlspecialchars($s['waybill_number']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p class="empty">Отгрузок пока нет.</p>
            <?php endif; ?>
        </div>

        <footer>
            Все данные сохраняются в архиве без удаления. Система соответствует требованиям Минздрава РБ и Госстандарта.
        </footer>
    </div>
</body>
</html>