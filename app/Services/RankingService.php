<?php

namespace App\Services;

use Illuminate\Support\Facades\Redis;

class RankingService
{
    private string $prefix = 'ranking:pool:';

    public function updatePool(int $poolId, array $entries): void
    {
        $key = $this->prefix . $poolId;

        Redis::del($key);

        foreach ($entries as $entry) {
            Redis::zadd($key, $entry['total_points'], json_encode([
                'user_id'      => $entry['user_id'],
                'name'         => $entry['name'],
                'handle'       => $entry['handle'],
                'avatar_url'   => $entry['avatar_url'],
                'is_vip'       => $entry['is_vip'],
                'total_points' => $entry['total_points'],
                'current_rank' => $entry['rank'],
                'previous_rank'=> $entry['previous_rank'],
            ]));
        }
    }

    public function getPoolRanking(int $poolId, int $limit = 50): array
    {
        $key = $this->prefix . $poolId;

        $raw = Redis::zrevrange($key, 0, $limit - 1);

        return array_map(fn (string $item) => json_decode($item, true), $raw);
    }

    public function getUserRank(int $poolId, int $userId): ?int
    {
        $key = $this->prefix . $poolId;
        $all = Redis::zrevrange($key, 0, -1);

        foreach ($all as $index => $item) {
            $data = json_decode($item, true);
            if ($data['user_id'] === $userId) {
                return $index + 1;
            }
        }

        return null;
    }

    public function clearPool(int $poolId): void
    {
        Redis::del($this->prefix . $poolId);
    }
}
