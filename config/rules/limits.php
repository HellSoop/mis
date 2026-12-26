<?php

return [
    'whole_blood' => ['male' => 5, 'female' => 4],
    'granulocytes' => 3,
    'plasma_ml' => 16000,
    // Порог предупреждения и оценка объёма прошлой сдачи при отсутствии данных.
    'planned_plasma_ml' => 600,
    'combined' => ['plasma', 'platelets'],
    'min_age' => 18,
    'min_weight' => 50,
    'min_bmi' => 18.5,
    'max_bmi' => 40,
];
