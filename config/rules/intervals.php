<?php

// Дни до следующей сдачи по приложению 7 приказа 1166н.
// В учебном расписании эритроциты — одна единица, комбинированная — плазма и тромбоциты.
$blood = ['whole_blood' => 60, 'red_cells' => 60, 'plasma' => 30, 'platelets' => 30, 'granulocytes' => 30];
return [
    'whole_blood' => $blood,
    'red_cells' => $blood,
    'double_red_cells' => ['whole_blood' => 120, 'red_cells' => 90, 'plasma' => 60, 'platelets' => 60, 'granulocytes' => 60],
    'plasma' => array_fill_keys(array_keys($blood), 14),
    'platelets' => array_fill_keys(array_keys($blood), 14),
    'granulocytes' => array_replace(array_fill_keys(array_keys($blood), 30), ['granulocytes' => 60]),
];
