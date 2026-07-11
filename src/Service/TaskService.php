<?php

namespace App\Service;

use App\Entity\Task;
use App\Enum\TaskStatus;
use App\Exception\InvalidStatusException;
use App\Exception\TaskNotFoundException;
use App\Repository\TaskRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;


class TaskService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly TaskRepository $taskRepository,
        private readonly LoggerInterface $logger,
        private readonly int $maxNewTasks = 5,
    ) {}

    public function createTask(string $title, ?string $description = null): Task
    {
        $title = trim($title);
        if ($title === '') {
            throw new \InvalidArgumentException('Название задачи обязательно и не может быть пустым');
        }

        $newCount = $this->taskRepository->countByStatus(TaskStatus::NEW);
        $status = $newCount >= $this->maxNewTasks ? TaskStatus::PENDING : TaskStatus::NEW;

        $task = new Task($title, $description !== null && trim($description) !== '' ? trim($description) : null, $status);

        $this->em->persist($task);
        $this->em->flush();

        $this->logger->info('Создана задача', [
            'task_id' => $task->getId(),
            'title' => $task->getTitle(),
            'status' => $task->getStatus()->value,
        ]);

        return $task;
    }


    public function listTasks(?string $statusFilter = null): array
    {
        $status = $this->resolveStatusOrNull($statusFilter);

        return $this->taskRepository->findByStatus($status);
    }


    public function listTasksFiltered(?string $statusFilter, ?string $fromStr, ?string $toStr): array
    {
        $status = $this->resolveStatusOrNull($statusFilter);
        $from = $fromStr !== null ? $this->parseDate($fromStr, 'from') : null;
        $to = $toStr !== null ? $this->parseDate($toStr, 'to') : null;

        return $this->taskRepository->findByFilters($status, $from, $to);
    }

    public function getTask(int $id): Task
    {
        $task = $this->taskRepository->find($id);
        if ($task === null) {
            throw new TaskNotFoundException($id);
        }

        return $task;
    }

    public function changeStatus(int $id, string $newStatusValue): Task
    {
        $task = $this->getTask($id);
        $newStatus = $this->resolveStatus($newStatusValue);

        $this->applyStatusChange($task, $newStatus);
        $this->em->flush();

        return $task;
    }


    public function moveAllNewToInProgress(): array
    {
        $newTasks = $this->taskRepository->findByStatus(TaskStatus::NEW);

        foreach ($newTasks as $task) {
            $this->applyStatusChange($task, TaskStatus::IN_PROGRESS);
        }

        $this->em->flush();

        return $newTasks;
    }


    private function applyStatusChange(Task $task, TaskStatus $newStatus): void
    {
        $oldStatus = $task->getStatus();

        if ($oldStatus === $newStatus) {
            return;
        }

        $task->setStatus($newStatus);

        $this->logger->info('Изменён статус задачи', [
            'task_id' => $task->getId(),
            'old_status' => $oldStatus->value,
            'new_status' => $newStatus->value,
        ]);

        if ($oldStatus === TaskStatus::NEW && $newStatus !== TaskStatus::NEW) {
            $oldestPending = $this->taskRepository->findOldestPending();
            if ($oldestPending !== null) {
                $oldestPending->setStatus(TaskStatus::NEW);
                $this->logger->info('Задача продвинута из очереди pending в new', [
                    'task_id' => $oldestPending->getId(),
                ]);
            }
        }
    }

    private function resolveStatus(string $value): TaskStatus
    {
        $status = TaskStatus::tryFrom($value);
        if ($status === null) {
            throw new InvalidStatusException($value);
        }

        return $status;
    }

    private function resolveStatusOrNull(?string $value): ?TaskStatus
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $this->resolveStatus($value);
    }

    private function parseDate(string $value, string $field): \DateTimeImmutable
    {
        try {
            return new \DateTimeImmutable($value);
        } catch (\Exception) {
            throw new \InvalidArgumentException(sprintf('Некорректный формат даты в параметре "%s": %s', $field, $value));
        }
    }
}
