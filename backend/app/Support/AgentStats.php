<?php

namespace App\Support;

use App\Models\Listing;
use App\Models\Plan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Agent commission counts: an ad counts in the month it first went live (approved by admin), on the package
 * and commission it had at that moment. Pending and rejected ads are not counted; deleted ads still are.
 * Renewals and later upgrades don't count again.
 */
class AgentStats
{
    /** "2026-12" from the query string, or this month. */
    public static function month(?string $value): CarbonImmutable
    {
        if ($value && preg_match('/^\d{4}-\d{2}$/', $value)) {
            return CarbonImmutable::createFromFormat('Y-m-d', $value . '-01')->startOfMonth();
        }

        return CarbonImmutable::now()->startOfMonth();
    }

    /** Packages in display order with their commission per ad. */
    public static function plans(): Collection
    {
        return Plan::orderBy('sort')->get(['id', 'key', 'name', 'agent_commission']);
    }

    /**
     * [agent_id => ['plans' => [plan_id => count], 'rs' => [plan_id => Rs.], 'ads' => total, 'self' => posted by the agent,
     *   'customer' => posted by customers with the agent ID, 'commission' => Rs., 'pending' => n]]
     *
     * @param  int[]|null  $agentIds  only these agents (null = all)
     */
    public static function forMonth(CarbonImmutable $month, ?array $agentIds = null): array
    {
        $published = Listing::withTrashed()->whereNotNull('agent_id')
            ->whereBetween('first_published_at', [$month, $month->endOfMonth()])
            ->when($agentIds !== null, fn ($q) => $q->whereIn('agent_id', $agentIds))
            ->selectRaw('agent_id, agent_posted, coalesce(agent_plan_id, plan_id) as pid, count(*) as n, sum(coalesce(agent_commission, 0)) as rs')
            ->groupBy('agent_id', 'agent_posted', 'pid')->get();
        $pending = Listing::whereNotNull('agent_id')->where('status', 'pending')
            ->when($agentIds !== null, fn ($q) => $q->whereIn('agent_id', $agentIds))
            ->selectRaw('agent_id, count(*) as n')->groupBy('agent_id')->pluck('n', 'agent_id');

        $out = [];
        foreach ($published as $row) {
            $a = &$out[$row->agent_id];
            $a['plans'][$row->pid] = ($a['plans'][$row->pid] ?? 0) + (int) $row->n;
            $a['rs'][$row->pid] = ($a['rs'][$row->pid] ?? 0) + (int) $row->rs;
            $a['ads'] = ($a['ads'] ?? 0) + (int) $row->n;
            $side = $row->agent_posted ? 'self' : 'customer';
            $a[$side] = ($a[$side] ?? 0) + (int) $row->n;
            $a['commission'] = ($a['commission'] ?? 0) + (int) $row->rs;
            unset($a);
        }
        foreach ($pending as $id => $n) {
            $out[$id]['pending'] = (int) $n;
        }
        foreach ($out as &$a) {
            $a += static::empty();
        }
        unset($a);

        return $out;
    }

    public static function empty(): array
    {
        return ['plans' => [], 'rs' => [], 'ads' => 0, 'self' => 0, 'customer' => 0, 'commission' => 0, 'pending' => 0];
    }
}
