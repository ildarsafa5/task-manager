<?php

namespace App\Controller\Api;

use App\Service\TaskService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;


#[Route('/api/v1/tasks')]
class TaskController
{
    public function __construct(private readonly TaskService $taskService)
    {
    }

    #[Route('', name: 'api_tasks_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $status = $request->query->get('status');
        $from = $request->query->get('from');
        $to = $request->query->get('to');

        $tasks = $this->taskService->listTasksFiltered($status, $from, $to);

        return new JsonResponse(array_map(fn ($t) => $t->toArray(), $tasks));
    }

    #[Route('/{id<\d+>}', name: 'api_tasks_get', methods: ['GET'])]
    public function get(int $id): JsonResponse
    {
        $task = $this->taskService->getTask($id);

        return new JsonResponse($task->toArray());
    }

    #[Route('', name: 'api_tasks_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];

        if (!isset($data['title'])) {
            return new JsonResponse(['error' => 'Поле "title" обязательно'], Response::HTTP_BAD_REQUEST);
        }

        $task = $this->taskService->createTask($data['title'], $data['description'] ?? null);

        return new JsonResponse($task->toArray(), Response::HTTP_CREATED);
    }

    #[Route('/{id<\d+>}', name: 'api_tasks_change_status', methods: ['PUT'])]
    public function changeStatus(int $id, Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];

        if (!isset($data['status'])) {
            return new JsonResponse(['error' => 'Поле "status" обязательно'], Response::HTTP_BAD_REQUEST);
        }

        $task = $this->taskService->changeStatus($id, $data['status']);

        return new JsonResponse($task->toArray());
    }
}
