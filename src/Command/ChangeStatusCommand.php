<?php

namespace App\Command;

use App\Exception\InvalidStatusException;
use App\Exception\TaskNotFoundException;
use App\Service\TaskService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:task:change-status',
    description: 'Сменить статус задачи. Без аргументов — все задачи new переводятся в in_progress.'
)]
class ChangeStatusCommand extends Command
{
    public function __construct(private readonly TaskService $taskService)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('id', InputArgument::OPTIONAL, 'ID задачи')
            ->addArgument('status', InputArgument::OPTIONAL, 'Новый статус (new, in_progress, done, pending, cancelled)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $id = $input->getArgument('id');
        $status = $input->getArgument('status');

        if ($id === null && $status === null) {
            $changed = $this->taskService->moveAllNewToInProgress();
            $io->success(sprintf('Переведено задач из "new" в "in_progress": %d', count($changed)));

            foreach ($changed as $task) {
                $io->writeln(sprintf(' - #%d %s', $task->getId(), $task->getTitle()));
            }

            return Command::SUCCESS;
        }

        if ($id === null || $status === null) {
            $io->error('Нужно указать оба аргумента: id и status, либо не указывать ни одного.');

            return Command::FAILURE;
        }

        try {
            $task = $this->taskService->changeStatus((int) $id, $status);
        } catch (TaskNotFoundException|InvalidStatusException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $io->success(sprintf('Задача #%d переведена в статус "%s"', $task->getId(), $task->getStatus()->value));
        $output->writeln(json_encode($task->toArray(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        return Command::SUCCESS;
    }
}
