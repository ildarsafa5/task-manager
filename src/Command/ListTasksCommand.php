<?php

namespace App\Command;

use App\Exception\InvalidStatusException;
use App\Service\TaskService;
use Symfony\Component\Console\Attribute\AsArgument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:task:list',
    description: 'Показать список задач в виде таблицы (с опциональным фильтром по статусу)'
)]
class ListTasksCommand extends Command
{
    public function __construct(private readonly TaskService $taskService)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('status', InputArgument::OPTIONAL, 'Фильтр по статусу (new, in_progress, done, pending, cancelled)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $statusFilter = $input->getArgument('status');

        try {
            $tasks = $this->taskService->listTasks($statusFilter);
        } catch (InvalidStatusException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        if (count($tasks) === 0) {
            $io->note('Задачи не найдены.');

            return Command::SUCCESS;
        }

        $rows = array_map(static fn ($task) => [
            $task->getId(),
            $task->getTitle(),
            $task->getDescription() ?? '',
            $task->getStatus()->value,
            $task->getCreatedAt()->format('Y-m-d H:i:s'),
            $task->getUpdatedAt()->format('Y-m-d H:i:s'),
        ], $tasks);

        $io->table(['ID', 'Title', 'Description', 'Status', 'Created at', 'Updated at'], $rows);

        return Command::SUCCESS;
    }
}
