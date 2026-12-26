<?php

namespace App\Services;

use App\Core\Database;
use App\Repositories\{AppointmentRepository, NotificationRepository};
use DateTimeImmutable;
use DomainException;

final class AppointmentService
{
    public function __construct(
        private readonly AppointmentRepository $repository,
        private readonly EligibilityService $eligibility,
        private readonly NotificationRepository $notifications,
        private readonly NotificationService $notificationService,
    ) {
    }

    public function planning(string $id): array
    {
        $donor = $this->repository->donor($id);
        $history = $this->repository->history($id, $donor['today']);
        $deferrals = $this->repository->deferrals($id);
        $types = $this->repository->types();
        $assessments = [];
        foreach ($types as $type) {
            $assessments[$type['id']] = $this->eligibility->assessment($donor, $history, $deferrals, $type['code']);
        }
        return compact('donor', 'types', 'deferrals', 'assessments');
    }

    public function home(string $id, array $planning): array
    {
        return [
            'types' => $planning['types'],
            'centers' => $this->repository->centers(),
            'planned' => $planning['donor']['planned_donation_type_id'],
            'secondsToMidnight' => (int) $planning['donor']['seconds_to_midnight'],
            'deferral' => $this->activeDeferral($planning['deferrals'], $planning['donor']['today']),
            'visit' => $this->repository->current($id),
            'restrictions' => array_map(static fn ($row) => $row['message'], $planning['assessments']),
            'plasmaWarnings' => array_filter(array_map(
                static fn ($row) => $row['plasma_warning'],
                $planning['assessments'],
            )),
        ];
    }

    private function activeDeferral(array $deferrals, string $today): ?string
    {
        $resume = null;
        foreach ($deferrals as $row) {
            if ($row['starts_on'] > $today) {
                break;
            }
            if ($row['resumes'] === null) {
                return 'Действует медотвод без даты окончания.';
            }
            if ($row['resumes'] > $today) {
                $resume = max($resume, $row['resumes']);
            }
        }
        if (!$resume) {
            return null;
        }
        $lastDay = (new DateTimeImmutable($resume))->modify('-1 day');
        return 'Медотвод действует по ' . $lastDay->format('d.m.Y') . ' включительно.';
    }

    public function plan(string $id, string $type): void
    {
        Database::transaction(fn () => $this->savePlan($id, $type));
    }

    private function savePlan(string $id, string $type): void
    {
        if (!$this->repository->plan($id, $type)) {
            throw new DomainException('Вид донации недоступен.');
        }
        $this->notificationService->checkInterval($id);
    }

    public function slots(string $id, string $type, string $center): array
    {
        $this->check($id, $type);
        return $this->repository->slots($id, $type, $center);
    }

    private function check(string $id, string $type, bool $lock = false): void
    {
        $donor = $this->repository->donor($id, $lock);
        $code = array_column($this->repository->types(), 'code', 'id')[$type] ?? null;
        if (!$donor || !$code) {
            throw new DomainException('Обновите страницу и повторите выбор.');
        }
        if ($this->repository->current($id)) {
            throw new DomainException('У вас уже есть запись. Обновите страницу, чтобы увидеть её.');
        }
        $reason = $this->eligibility->restriction(
            $donor, $this->repository->history($id, $donor['today']), $this->repository->deferrals($id), $code
        );
        if ($reason) {
            throw new DomainException($reason);
        }
    }

    public function create(string $id, string $type, string $center, string $slot): void
    {
        Database::transaction(function () use ($id, $type, $center, $slot) {
            $this->check($id, $type, true);
            $this->repository->lockSlot($slot);
            if (!$this->repository->slots($id, $type, $center, $slot)) {
                throw new DomainException('Это время уже недоступно. Выберите другое.');
            }
            $appointment = $this->repository->create($id, $slot);
            $this->savePlan($id, $type);
            $this->notifications->appointmentChanged($appointment, 'appointment');
        });
    }

    public function cancel(string $id, string $appointment): void
    {
        Database::transaction(function () use ($id, $appointment) {
            if (!$this->repository->donor($id, true) || !$this->repository->cancel($id, $appointment)) {
                throw new DomainException('Запись уже недоступна. Обновите страницу.');
            }
            $this->notifications->appointmentChanged($appointment, 'cancellation');
        });
    }
}
