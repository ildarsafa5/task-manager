<?php

namespace App\Exception;

class TaskNotFoundException extends \RuntimeException
{
    public function __construct(int $id)
    {
        parent::__construct(sprintf('Задача с id=%d не найдена', $id));
    }
}
