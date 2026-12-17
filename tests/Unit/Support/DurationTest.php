<?php

declare(strict_types=1);

use App\Support\Duration;

test('duration helpers convert to seconds', function (): void {
    expect(Duration::minutes(2))->toBe(120)
        ->and(Duration::hours(1))->toBe(3600)
        ->and(Duration::days(1))->toBe(86400);
});
