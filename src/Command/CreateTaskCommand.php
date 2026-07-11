<?php

namespace App\Command;

use App\Service\TaskService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:task:create',
    description: 'Создать новую задачу в интерактивном режиме'
)]
class CreateTaskCommand extends Command
{
    public function __construct(private readonly TaskService $taskService)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $helper = $this->getHelper('question');

        $titleQuestion = new Question('Название задачи (обязательно): ');
        $titleQuestion->setValidator(function ($answer) {
            if ($answer === null || trim((string) $answer) === '') {
                throw new \RuntimeException('Название не может быть пустым.');
            }

            return $answer;
        });
        $title = $helper->ask($input, $output, $titleQuestion);

        $descriptionQuestion = new Question('Описание (необязательно, Enter чтобы пропустить): ', '');
        $description = $helper->ask($input, $output, $descriptionQuestion);

        $task = $this->taskService->createTask($title, $description ?: null);

        $output->writeln(json_encode($task->toArray(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        return Command::SUCCESS;
    }
}
