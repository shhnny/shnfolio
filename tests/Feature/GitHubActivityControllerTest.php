<?php

use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

const GITHUB_ACTIVITY_TEST_API_URL = 'https://gh-calendar.rschristian.dev/user/shhnny';
const GITHUB_ACTIVITY_TEST_CACHE_KEY = 'portfolio.github-activity';

/**
 * @return array{
 *     total: int,
 *     contributions: list<list<array{date: string, count: int, intensity: string}>>
 * }
 */
function githubActivityResponseFixture(): array
{
    $startDate = new DateTimeImmutable('2026-01-04T00:00:00+00:00');
    $weeks = [];

    for ($weekIndex = 0; $weekIndex < 53; $weekIndex++) {
        $days = [];
        $dayCount = $weekIndex === 52 ? 2 : 7;

        for ($dayIndex = 0; $dayIndex < $dayCount; $dayIndex++) {
            $date = $startDate->modify(
                '+'.(($weekIndex * 7) + $dayIndex).' days',
            );

            $days[] = [
                'date' => $date->format('Y-m-d'),
                'count' => 0,
                'intensity' => '0',
            ];
        }

        $weeks[] = $days;
    }

    $weeks[0][0] = [
        'date' => '2026-01-04',
        'count' => 2,
        'intensity' => '1',
    ];

    return [
        'total' => 2,
        'contributions' => $weeks,
    ];
}

test('the proxy returns validated activity data unchanged', function () {
    Http::preventStrayRequests();
    Http::fake([
        GITHUB_ACTIVITY_TEST_API_URL => Http::response(
            githubActivityResponseFixture(),
        ),
    ]);

    Cache::forget(GITHUB_ACTIVITY_TEST_CACHE_KEY);

    $this->actingAs(User::factory()->create())
        ->get(route('github.activity'))
        ->assertOk()
        ->assertJsonPath('total', 2)
        ->assertJsonPath('contributions.0.0.date', '2026-01-04')
        ->assertJsonPath('contributions.0.0.count', 2)
        ->assertJsonPath('contributions.0.0.intensity', '1')
        ->assertJsonPath('contributions.52.1.date', '2027-01-04');

    Http::assertSent(fn (Request $request): bool => $request->url() === GITHUB_ACTIVITY_TEST_API_URL);
});

test('guests can access the public activity proxy', function () {
    Http::preventStrayRequests();
    Http::fake([
        GITHUB_ACTIVITY_TEST_API_URL => Http::response(
            githubActivityResponseFixture(),
        ),
    ]);

    Cache::forget(GITHUB_ACTIVITY_TEST_CACHE_KEY);

    $this->actingAsGuest()
        ->get(route('github.activity'))
        ->assertOk()
        ->assertJsonPath('total', 2);
});

test('successful activity responses are cached', function () {
    Http::preventStrayRequests();
    Http::fake([
        GITHUB_ACTIVITY_TEST_API_URL => Http::response(
            githubActivityResponseFixture(),
        ),
    ]);

    Cache::forget(GITHUB_ACTIVITY_TEST_CACHE_KEY);

    $this->get(route('github.activity'))->assertOk();
    $this->get(route('github.activity'))->assertOk();

    Http::assertSentCount(1);
});

test('the proxy returns 502 when the external service fails without caching the failure', function () {
    Http::preventStrayRequests();
    Http::fake([
        GITHUB_ACTIVITY_TEST_API_URL => Http::response(['error' => 'Unavailable'], 503),
    ]);

    Cache::forget(GITHUB_ACTIVITY_TEST_CACHE_KEY);

    $this->get(route('github.activity'))
        ->assertStatus(502)
        ->assertExactJson([
            'message' => 'GitHub activity is temporarily unavailable.',
        ]);
    $this->get(route('github.activity'))->assertStatus(502);

    Http::assertSentCount(2);
});

test('the proxy returns 502 when the external connection fails', function () {
    Http::preventStrayRequests();
    Http::fake([
        GITHUB_ACTIVITY_TEST_API_URL => Http::failedConnection(),
    ]);

    Cache::forget(GITHUB_ACTIVITY_TEST_CACHE_KEY);

    $this->get(route('github.activity'))
        ->assertStatus(502)
        ->assertExactJson([
            'message' => 'GitHub activity is temporarily unavailable.',
        ]);
});

test('the proxy returns 502 for invalid JSON', function () {
    Http::preventStrayRequests();
    Http::fake([
        GITHUB_ACTIVITY_TEST_API_URL => Http::response(
            'not valid JSON',
            200,
            ['Content-Type' => 'application/json'],
        ),
    ]);

    Cache::forget(GITHUB_ACTIVITY_TEST_CACHE_KEY);

    $this->get(route('github.activity'))->assertStatus(502);
});

test('the proxy returns 502 when the response has an invalid contribution structure', function () {
    Http::preventStrayRequests();
    $activity = githubActivityResponseFixture();
    array_pop($activity['contributions']);

    Http::fake([
        GITHUB_ACTIVITY_TEST_API_URL => Http::response($activity),
    ]);

    Cache::forget(GITHUB_ACTIVITY_TEST_CACHE_KEY);

    $this->get(route('github.activity'))
        ->assertStatus(502)
        ->assertExactJson([
            'message' => 'GitHub activity is temporarily unavailable.',
        ]);
});

test('the proxy accepts an empty activity response with a zero total', function () {
    Http::preventStrayRequests();
    Http::fake([
        GITHUB_ACTIVITY_TEST_API_URL => Http::response([
            'total' => 0,
            'contributions' => [],
        ]),
    ]);

    Cache::forget(GITHUB_ACTIVITY_TEST_CACHE_KEY);

    $this->get(route('github.activity'))
        ->assertOk()
        ->assertExactJson([
            'total' => 0,
            'contributions' => [],
        ]);
});
