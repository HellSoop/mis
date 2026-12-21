<?php
// TODO: удалить файл и его подключение после подключения PHP и PostgreSQL.
// Все данные и доступность записи в макете вымышлены.
$history = require __DIR__ . '/history.php';
return [
    'donor' => require __DIR__ . '/donor.php',
    'donations' => count($history),
    'recipients' => count(array_unique(array_merge(...array_column($history, 'recipients')))) ?: null,
    'credited' => count($history),
    'goal' => 40,
    'types' => ['Цельная кровь', 'Плазма', 'Тромбоциты', 'Эритроциты', 'Гранулоциты', 'Комбинированная'],
    'tip' => 'Возьмите с собой паспорт. Перед визитом проверьте адрес и часы работы пункта сдачи.',
    'messages' => require __DIR__ . '/notifications.php',
    'notificationTypes' => [
        'notifyIntervalEnd' => 'Окончание интервала',
        'appointment' => 'Оформление заявки',
        'cancellation' => 'Отмена заявки',
        'deferral' => 'Окончание медотвода',
    ],
];
