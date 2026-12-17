<?php

declare(strict_types=1);

use App\Enums\HealthStatus;
use Illuminate\Support\Facades\Redis;

test('health reports up when the database and redis answer', function (): void {
    Redis::shouldReceive('connection->command')->with('ping')->andReturn(true);

    $this->getJson('/api/health')
        ->assertOk()
        ->assertJsonPath('status', HealthStatus::Up->value)
        ->assertJsonPath('checks.database.status', HealthStatus::Up->value)
        ->assertJsonPath('checks.redis.status', HealthStatus::Up->value);
});

test('health reports 503 when a dependency is down, without leaking the error', function (): void {
    Redis::shouldReceive('connection->command')->with('ping')->andThrow(new RuntimeException('Connection refused at 10.0.0.5'));

    $response = $this->getJson('/api/health')
        ->assertServiceUnavailable()
        ->assertJsonPath('status', HealthStatus::Down->value)
        ->assertJsonPath('checks.database.status', HealthStatus::Up->value)
        ->assertJsonPath('checks.redis.status', HealthStatus::Down->value);

    expect($response->getContent())->not->toContain('10.0.0.5');
});
