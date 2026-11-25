<?php

use App\Services\RegularizedLinearRegression;

it('learns regression parameters from supervised samples', function () {
    $samples = [];

    for ($value = 0; $value < 20; $value++) {
        $samples[] = [
            'features' => [1.0, (float) $value],
            'target' => 4.0 + (2.5 * $value),
        ];
    }

    $model = new RegularizedLinearRegression;
    $coefficients = $model->fit($samples, 0.01);
    $prediction = $model->predict([1.0, 20.0], $coefficients);

    expect($coefficients)->toHaveCount(2)
        ->and($coefficients[0])->not->toBe(0.0)
        ->and($coefficients[1])->not->toBe(0.0)
        ->and(abs($prediction - 54.0))->toBeLessThan(0.5);
});

it('rejects prediction vectors that do not match fitted parameters', function () {
    $model = new RegularizedLinearRegression;

    expect(fn () => $model->predict([1.0], [1.0, 2.0]))
        ->toThrow(InvalidArgumentException::class);
});
