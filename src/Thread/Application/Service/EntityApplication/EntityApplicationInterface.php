<?php

declare(strict_types=1);

namespace App\Thread\Application\Service\EntityApplication;

interface EntityApplicationInterface
{
    public function create(mixed $data, mixed ...$args): mixed;
}
