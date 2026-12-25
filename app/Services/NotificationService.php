<?php

namespace App\Services;

use App\Core\Database;
use App\Repositories\{AppointmentRepository, NotificationRepository};
use DateTimeImmutable;
use Throwable;

final class NotificationService
{
    public function __construct(
        private readonly NotificationRepository $notifications,
        private readonly AppointmentRepository $appointments,
        private readonly EligibilityService $eligibility,
    ) {
    }

    public function setIntervalEnabled(string $id, bool $enabled): void
    {
        Database::transaction(function () use ($id, $enabled) {
            $this->notifications->setIntervalEnabled($id, $enabled);
            if ($enabled) {
                $this->checkInterval($id);
            }
        });
    }

    public function process(): bool
    {
        $ok = true;
        foreach ($this->notifications->candidates() as $id) {
            try {
                Database::transaction(function () use ($id) {
                    $donor = $this->appointments->donor($id, true);
                    if ($donor) {
                        $this->notifications->deferralsEnded($id, $donor['today']);
                        $this->checkInterval($id, $donor);
                    }
                });
            } catch (Throwable $error) {
                // Ошибка в данных одного донора не должна останавливать обработку остальных.
                error_log((string) $error);
                $ok = false;
            }
        }
        return $ok;
    }

    // Вызывается внутри транзакции после блокировки или обновления строки донора.
    public function checkInterval(string $id, ?array $donor = null): void
    {
        $donor ??= $this->appointments->donor($id);
        $typeId = $donor['planned_donation_type_id'] ?? null;
        if ($typeId === null || !$donor['notify_interval_end']) {
            return;
        }
        $history = $this->appointments->history($id, $donor['today']);
        if (!$history) {
            return;
        }
        $type = array_column($this->appointments->types(), null, 'id')[$typeId];
        $assessment = $this->eligibility->assessment($donor, $history, $this->appointments->deferrals($id), $type['code']);
        if ($assessment['days'] !== 0 || $assessment['ready_on'] === null) {
            return;
        }
        $date = $assessment['ready_on'];
        $event = "interval_end:{$type['code']}:$date";
        $body = sprintf(
            'Для вида «%s» расчётный срок ожидания завершён %s. Проверить доступность записи и выбрать время можно на главной странице.',
            $type['name'],
            (new DateTimeImmutable($date))->format('d.m.Y'),
        );
        $this->notifications->intervalEnded($id, $typeId, $event, $body);
    }
}
