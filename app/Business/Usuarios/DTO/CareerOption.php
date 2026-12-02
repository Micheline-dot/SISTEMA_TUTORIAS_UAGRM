<?php

namespace App\Business\Usuarios\DTO;

final readonly class CareerOption
{
    public function __construct(
        public string $id,
        public string $name,
    ) {
    }
}
