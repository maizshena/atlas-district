<?php

namespace App\Services;

class OrderNumberGenerator
{
    public function next(): string
    {
        return 'INV-'.now()->format('Ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
    }
}
