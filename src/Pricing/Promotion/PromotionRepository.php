<?php

declare(strict_types=1);

namespace App\Pricing\Promotion;

interface PromotionRepository
{
    /**
     * @throws PromotionException when the code does not exist
     */
    public function get(string $code): Promotion;
}
