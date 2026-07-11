<?php

namespace App\Controller;

use App\Service\TaskService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

class WebController
{
    public function __construct(
        private readonly TaskService $taskService,
        private readonly Environment $twig,
    ) {
    }

    #[Route('/tasks', name: 'web_tasks_list', methods: ['GET'])]
    public function list(): Response
    {
        $tasks = $this->taskService->listTasks();

        return new Response($this->twig->render('tasks/list.html.twig', [
            'tasks' => $tasks,
        ]));
    }
}
