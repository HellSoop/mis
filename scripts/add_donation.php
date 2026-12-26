<?php

declare(strict_types=1);

use App\Repositories\AppointmentRepository;
use App\Repositories\DonationEntryRepository;
use App\Validators\Uuid;

require dirname(__DIR__) . '/bootstrap.php';

function prompt(string $label): string
{
    echo $label . ': ';
    $line = fgets(STDIN);
    if ($line === false) {
        throw new DomainException('Ввод завершён. Донация не сохранена.');
    }
    return trim($line);
}

function choose(string $label, array $options, ?string $default = null): string
{
    if (!$options) {
        throw new DomainException("Нет вариантов для выбора «$label».");
    }
    echo "\n$label\n";
    $keys = array_keys($options);
    foreach ($keys as $index => $key) {
        echo ($index + 1) . '. ' . $options[$key] . "\n";
    }
    $index = array_search($default, $keys, true);
    while (true) {
        $answer = prompt('Номер' . ($index === false ? '' : ' [Enter — ' . ($index + 1) . ']'));
        if ($answer === '' && $index !== false) {
            return $default;
        }
        if (ctype_digit($answer) && isset($keys[(int) $answer - 1])) {
            return (string) $keys[(int) $answer - 1];
        }
        echo "Введите номер из списка.\n";
    }
}

function donationDay(string $today, ?string $planned): string
{
    $days = [];
    if ($planned !== null && $planned <= $today) {
        $days[$planned] = "$planned (дата заявки)";
    }
    foreach (range(0, 6) as $ago) {
        $day = (new DateTimeImmutable($today))->modify("-$ago days")->format('Y-m-d');
        $days[$day] ??= $day;
    }
    $day = choose('Фактическая дата сдачи', $days + ['other' => 'Другая дата'], array_key_first($days));
    while ($day === 'other') {
        $input = prompt('Дата в формате ГГГГ-ММ-ДД');
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $input);
        if ($date && $date->format('Y-m-d') === $input && $input >= '0001-01-01' && $input <= $today) {
            return $input;
        }
        echo "Введите существующую дату не позднее сегодняшней.\n";
    }
    return $day;
}

function readParts(array $components, string $type): array
{
    $available = array_column($components, null, 'id');
    $parts = [];
    do {
        if ($type === 'combined') {
            $id = choose('Добавить компонент', array_column($available, 'name', 'id'));
            $component = $available[$id];
        } else {
            $component = array_column($components, null, 'code')[$type] ?? throw new DomainException('Компонент отсутствует в справочнике.');
        }
        do {
            $volume = str_replace(',', '.', prompt($component['name'] . ' — объём в мл (до 2 знаков после запятой)'));
        } while (!preg_match('/^\d{1,5}(?:\.\d{1,2})?$/D', $volume) || (float) $volume <= 0);
        $units = null;
        if ($component['code'] === 'red_cells') {
            $number = choose('Количество единиц эритроцитов', ['one' => '1', 'two' => '2', 'other' => 'Другое количество']);
            if ($number === 'other') {
                do {
                    $value = prompt('Количество единиц (1–32767)');
                } while (!ctype_digit($value) || (int) $value < 1 || (int) $value > 32767);
                $units = (int) $value;
            } else {
                $units = $number === 'one' ? 1 : 2;
            }
        }
        $parts[] = ['id' => $component['id'], 'name' => $component['name'], 'volume' => $volume, 'units' => $units];
        unset($available[$component['id']]);
    } while ($type === 'combined' && (count($parts) < 2 || ($available &&
        choose('Состав донации', ['end' => 'Завершить', 'add' => 'Добавить компонент'], 'end') === 'add')));
    return $parts;
}

function run(): void
{
    $repo = new DonationEntryRepository();
    do {
        $donor = prompt('UUID донора');
        $person = Uuid::valid($donor) ? $repo->donor($donor) : null;
        if (!$person) {
            echo "Действующий донор с таким UUID не найден.\n";
        }
    } while (!$person);
    echo "$person[name] · дата рождения $person[birth_date]\n";

    do {
        $appointment = prompt('UUID заявки (Enter — без заявки)');
        $plan = Uuid::valid($appointment) ? $repo->appointment($donor, $appointment) : null;
        if ($appointment !== '' && !$plan) {
            echo "У донора нет доступной заявки с таким UUID.\n";
        }
    } while ($appointment !== '' && !$plan);
    if ($plan) {
        echo "По заявке: $plan[time] МСК · $plan[center] · $plan[type]\n";
    }
    $today = (new DateTimeImmutable('today', new DateTimeZone('Europe/Moscow')))->format('Y-m-d');
    $day = donationDay($today, $plan['day'] ?? null);
    $centers = array_column($repo->centers(), 'name', 'id');
    $center = choose('Фактический пункт сдачи', $centers, $plan['center_id'] ?? null);
    $types = array_column((new AppointmentRepository())->types(), null, 'id');
    $type = choose('Фактический вид донации', array_column($types, 'name', 'id'), $plan['donation_type_id'] ?? null);
    $parts = readParts($repo->components(), $types[$type]['code']);
    $payments = ['unpaid' => 'Безвозмездно', 'paid' => 'Платно'];
    $payment = choose('Оплата донации', $payments);
    echo "Анонимные ключи реципиентов вводятся по одному.\n";
    $recipients = [];
    while (($key = prompt('Ключ реципиента (Enter — завершить)')) !== '') {
        $recipients[] = $key;
    }
    $recipients = array_values(array_unique($recipients));
    sort($recipients, SORT_STRING);
    $appointment = $appointment === '' ? null : $appointment;
    $entry = compact('donor', 'appointment', 'day', 'center', 'type', 'parts', 'payment', 'recipients');

    do {
        $warnings = $repo->warnings($entry);
        echo "\nПроверьте донацию\n$person[name] · $person[birth_date] · $donor\n";
        echo 'Заявка: ' . ($appointment ?? 'без заявки') . "\n";
        echo "$day · $centers[$center] · {$types[$type]['name']} · $payments[$payment]\n";
        foreach ($parts as $part) {
            echo "$part[name]: $part[volume] мл" . ($part['units'] === null ? '' : ", единиц: $part[units]") . "\n";
        }
        echo 'Реципиенты: ' . ($recipients ? implode(', ', $recipients) : 'сведения отсутствуют') . "\n";
        foreach ($warnings as $warning) {
            echo "Внимание: $warning\n";
        }
        if (choose('Подтверждение', ['cancel' => 'Отменить ввод', 'save' => 'Сохранить'], 'cancel') === 'cancel') {
            echo "Ввод отменён.\n";
            return;
        }
        $id = $repo->save($entry, $warnings);
        if ($id === null) {
            echo "Состояние записей изменилось. Проверьте обновлённую сводку.\n";
        }
    } while ($id === null);
    echo "Донация сохранена: $id\n";
}

try {
    run();
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
