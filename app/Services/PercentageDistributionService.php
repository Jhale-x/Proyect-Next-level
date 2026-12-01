<?php

namespace App\Services;

use InvalidArgumentException;

class PercentageDistributionService
{
    /**
     * Allocate an integer total proportionally using Largest Remainder.
     * Keys are stable identifiers; ties are resolved by ascending numeric ID,
     * then lexicographically for non-numeric identifiers.
     */
    public function distribute(int $total, array $weights): array
    {
        if ($total < 0 || $weights === []) {
            throw new InvalidArgumentException('Se requiere un total no negativo y al menos un elemento.');
        }

        foreach ($weights as $weight) {
            if (!is_numeric($weight) || (float) (int) $weight !== (float) $weight || $weight < 0) {
                throw new InvalidArgumentException('Los pesos base deben ser enteros no negativos.');
            }
        }

        $sum = array_sum($weights);
        if ($sum <= 0) {
            $weights = array_fill_keys(array_keys($weights), 1);
            $sum = count($weights);
        }

        $result = [];
        $remainders = [];
        $allocated = 0;
        foreach ($weights as $key => $weight) {
            $numerator = $total * (int) $weight;
            $base = intdiv($numerator, (int) $sum);
            $result[$key] = $base;
            $remainders[$key] = $numerator % (int) $sum;
            $allocated += $base;
        }

        $keys = array_keys($weights);
        usort($keys, function ($left, $right) use ($remainders) {
            $remainderOrder = $remainders[$right] <=> $remainders[$left];
            return $remainderOrder !== 0 ? $remainderOrder : $this->compareKeys($left, $right);
        });

        for ($i = 0, $remaining = $total - $allocated; $i < $remaining; $i++) {
            $result[$keys[$i]]++;
        }

        return $result;
    }

    private function compareKeys(int|string $left, int|string $right): int
    {
        if (is_numeric($left) && is_numeric($right)) {
            return (int) $left <=> (int) $right;
        }
        return strcmp((string) $left, (string) $right);
    }
}
