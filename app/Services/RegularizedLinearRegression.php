<?php

namespace App\Services;

use InvalidArgumentException;
use RuntimeException;

class RegularizedLinearRegression
{
    /**
     * @param  array<int, array{features: array<int, float>, target: float}>  $samples
     * @return array<int, float>
     */
    public function fit(array $samples, float $regularization = 1.0): array
    {
        if ($samples === []) {
            throw new InvalidArgumentException('Model membutuhkan sampel pelatihan.');
        }

        $featureCount = count($samples[0]['features']);
        $matrix = array_fill(0, $featureCount, array_fill(0, $featureCount, 0.0));
        $targetVector = array_fill(0, $featureCount, 0.0);

        foreach ($samples as $sample) {
            if (count($sample['features']) !== $featureCount) {
                throw new InvalidArgumentException('Semua fitur pelatihan harus memiliki panjang yang sama.');
            }

            for ($row = 0; $row < $featureCount; $row++) {
                $targetVector[$row] += $sample['features'][$row] * $sample['target'];

                for ($column = 0; $column < $featureCount; $column++) {
                    $matrix[$row][$column] += $sample['features'][$row] * $sample['features'][$column];
                }
            }
        }

        for ($index = 1; $index < $featureCount; $index++) {
            $matrix[$index][$index] += $regularization;
        }

        return $this->solve($matrix, $targetVector);
    }

    /**
     * @param  array<int, float>  $features
     * @param  array<int, float>  $coefficients
     */
    public function predict(array $features, array $coefficients): float
    {
        if (count($features) !== count($coefficients)) {
            throw new InvalidArgumentException('Jumlah fitur prediksi tidak sesuai dengan model.');
        }

        $prediction = 0.0;

        foreach ($features as $index => $feature) {
            $prediction += $feature * $coefficients[$index];
        }

        return $prediction;
    }

    /**
     * @param  array<int, array<int, float>>  $matrix
     * @param  array<int, float>  $targetVector
     * @return array<int, float>
     */
    private function solve(array $matrix, array $targetVector): array
    {
        $size = count($targetVector);

        for ($pivot = 0; $pivot < $size; $pivot++) {
            $pivotRow = $pivot;

            for ($row = $pivot + 1; $row < $size; $row++) {
                if (abs($matrix[$row][$pivot]) > abs($matrix[$pivotRow][$pivot])) {
                    $pivotRow = $row;
                }
            }

            if (abs($matrix[$pivotRow][$pivot]) < 1.0e-12) {
                throw new RuntimeException('Parameter model tidak dapat dihitung dari data ini.');
            }

            if ($pivotRow !== $pivot) {
                [$matrix[$pivot], $matrix[$pivotRow]] = [$matrix[$pivotRow], $matrix[$pivot]];
                [$targetVector[$pivot], $targetVector[$pivotRow]] = [$targetVector[$pivotRow], $targetVector[$pivot]];
            }

            $divisor = $matrix[$pivot][$pivot];

            for ($column = $pivot; $column < $size; $column++) {
                $matrix[$pivot][$column] /= $divisor;
            }

            $targetVector[$pivot] /= $divisor;

            for ($row = 0; $row < $size; $row++) {
                if ($row === $pivot) {
                    continue;
                }

                $factor = $matrix[$row][$pivot];

                for ($column = $pivot; $column < $size; $column++) {
                    $matrix[$row][$column] -= $factor * $matrix[$pivot][$column];
                }

                $targetVector[$row] -= $factor * $targetVector[$pivot];
            }
        }

        return $targetVector;
    }
}
