<?php
// TODO: заменить демонстрационное расписание открытыми слотами из БД.
$centers = ['Центр крови им. О. К. Гаврилова', 'Отделение переливания крови городской больницы'];
$today = new DateTimeImmutable('today', new DateTimeZone('Europe/Moscow'));
$schedule = [];
foreach ($centers as $centerIndex => $center) {
    foreach ($data['types'] as $typeIndex => $type) {
        foreach ([1, 2, 4, 6, 8] as $offset) {
            $day = $today->modify('+' . ($offset + $centerIndex + $typeIndex) . ' days');
            $schedule[$center][$type][$day->format('Y-m-d')] = ($offset + $centerIndex) % 2
                ? ['09:00', '09:30', '10:15', '11:30']
                : ['10:00', '10:45', '12:00', '13:30'];
        }
    }
}
return $schedule;
