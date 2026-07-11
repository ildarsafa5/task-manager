<?php

namespace App\Exception;

class InvalidStatusException extends \InvalidArgumentException
{
    public function __construct(string $status)
    {
        parent::__construct(sprintf('Недопустимый статус задачи: "%s"', $status));
    }
}
