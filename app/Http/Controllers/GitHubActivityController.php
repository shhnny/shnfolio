<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class GitHubActivityController extends Controller
{
    private const string API_URL = 'https://gh-calendar.rschristian.dev/user/shhnny';

    private const string CACHE_KEY = 'portfolio.github-activity';

    private const int CACHE_TTL_MINUTES = 10;

    public function __invoke(): JsonResponse
    {
        try {
            $activity = Cache::remember(
                self::CACHE_KEY,
                now()->addMinutes(self::CACHE_TTL_MINUTES),
                fn (): array => $this->fetchActivity(),
            );
        } catch (ConnectionException|UnexpectedValueException) {
            return response()->json([
                'message' => 'GitHub activity is temporarily unavailable.',
            ], 502);
        }

        return response()->json($activity);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ConnectionException
     * @throws UnexpectedValueException
     */
    private function fetchActivity(): array
    {
        $response = Http::acceptJson()
            ->connectTimeout(3)
            ->timeout(8)
            ->get(self::API_URL);

        if (! $response->successful()) {
            throw new UnexpectedValueException;
        }

        $activity = $this->validatedActivity($response->json());

        if ($activity === null) {
            throw new UnexpectedValueException;
        }

        return $activity;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function validatedActivity(mixed $activity): ?array
    {
        if (! is_array($activity) || array_is_list($activity)) {
            return null;
        }

        $total = $activity['total'] ?? null;
        $weeks = $activity['contributions'] ?? null;

        if (
            ! is_int($total) ||
            $total < 0 ||
            ! is_array($weeks) ||
            ! array_is_list($weeks) ||
            ($weeks !== [] && count($weeks) !== 53) ||
            ($weeks === [] && $total !== 0)
        ) {
            return null;
        }

        foreach ($weeks as $week) {
            if (
                ! is_array($week) ||
                ! array_is_list($week) ||
                count($week) < 1 ||
                count($week) > 7
            ) {
                return null;
            }

            foreach ($week as $day) {
                if (! $this->isValidContributionDay($day)) {
                    return null;
                }
            }
        }

        return $activity;
    }

    private function isValidContributionDay(mixed $day): bool
    {
        if (! is_array($day) || array_is_list($day)) {
            return false;
        }

        $date = $day['date'] ?? null;
        $count = $day['count'] ?? null;
        $intensity = $day['intensity'] ?? null;

        if (
            ! is_string($date) ||
            preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) !== 1 ||
            ! checkdate(
                (int) substr($date, 5, 2),
                (int) substr($date, 8, 2),
                (int) substr($date, 0, 4),
            ) ||
            ! is_int($count) ||
            $count < 0
        ) {
            return false;
        }

        return (is_int($intensity) && $intensity >= 0 && $intensity <= 4) ||
            (is_string($intensity) && in_array($intensity, ['0', '1', '2', '3', '4'], true));
    }
}
