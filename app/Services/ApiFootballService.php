<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Carbon\Carbon;

class ApiFootballService
{
    private string $baseUrl;
    private string $apiKey;
    private int $dailyLimit;
    private string $quotaKey = 'api_football:calls_today';

    public function __construct()
    {
        $this->baseUrl = config('services.api_football.base_url');
        $this->apiKey = config('services.api_football.key');
        $this->dailyLimit = config('services.api_football.daily_limit', 100);
    }

    public function get(string $endpoint, array $params = []): array
    {
        $this->checkQuota();

        $response = Http::withHeaders([
            'x-apisports-key' => $this->apiKey,
        ])->get("{$this->baseUrl}/{$endpoint}", $params);

        $this->incrementQuota();

        if ($response->failed()) {
            Log::error('API-Football request failed', [
                'endpoint' => $endpoint,
                'status' => $response->status(),
            ]);
            return [];
        }

        return $response->json()['response'] ?? [];
    }

    public function getFixtures(int $leagueId, int $season): array
    {
        return $this->get('fixtures', ['league' => $leagueId, 'season' => $season]);
    }

    public function getFixturesByDate(string $date, int $leagueId): array
    {
        return $this->get('fixtures', ['date' => $date, 'league' => $leagueId, 'season' => date('Y')]);
    }

    public function getLiveFixtures(int $leagueId): array
    {
        return $this->get('fixtures', ['league' => $leagueId, 'live' => 'all']);
    }

    public function getPredictions(int $fixtureApiId): array
    {
        return $this->get('predictions', ['fixture' => $fixtureApiId]);
    }

    public function getQuotaUsed(): int
    {
        return (int) Redis::get($this->quotaKey);
    }

    public function getRemainingQuota(): int
    {
        return $this->dailyLimit - $this->getQuotaUsed();
    }

    private function checkQuota(): void
    {
        $used = $this->getQuotaUsed();

        if ($used >= $this->dailyLimit) {
            Log::critical('API-Football daily quota esgotada!', ['used' => $used, 'limit' => $this->dailyLimit]);
            throw new \RuntimeException("API-Football quota diária esgotada ({$used}/{$this->dailyLimit})");
        }

        if ($used >= 95) {
            Log::warning('API-Football quota crítica!', ['used' => $used, 'limit' => $this->dailyLimit]);
        }
    }

    private function incrementQuota(): void
    {
        Redis::incr($this->quotaKey);
        Redis::expireAt($this->quotaKey, Carbon::tomorrow()->startOfDay()->timestamp);

        Log::info('API-Football call', ['quota_used' => $this->getQuotaUsed()]);
    }
}
