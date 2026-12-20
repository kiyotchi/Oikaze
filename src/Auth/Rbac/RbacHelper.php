<?php

declare(strict_types=1);

namespace Oikaze\Auth\Rbac;

/**
 * Shared graph traversal / cycle detection for RBAC managers.
 */
final class RbacHelper
{
    /**
     * Collects all items reachable from $starts (BFS, cycle-safe).
     *
     * @param list<string> $starts
     * @param array<string, list<string>> $children parent => children
     * @param array<string, string> $items name => type (role|permission)
     * @return array<string, string> reachable item name => type
     */
    public static function reachable(array $starts, array $children, array $items): array
    {
        $result = [];
        $queue = array_values($starts);
        while ($queue !== []) {
            $name = array_shift($queue);
            if (!is_string($name) || isset($result[$name]) || !isset($items[$name])) {
                continue;
            }
            $result[$name] = $items[$name];
            foreach ($children[$name] ?? [] as $child) {
                $queue[] = $child;
            }
        }

        return $result;
    }

    /**
     * Whether adding $parent -> $child would create a cycle.
     *
     * @param array<string, list<string>> $children parent => children
     */
    public static function wouldCreateCycle(array $children, string $parent, string $child): bool
    {
        if ($parent === $child) {
            return true;
        }
        $stack = [$child];
        $seen = [];
        while ($stack !== []) {
            $current = array_pop($stack);
            if (!is_string($current)) {
                continue;
            }
            if ($current === $parent) {
                return true;
            }
            if (isset($seen[$current])) {
                continue;
            }
            $seen[$current] = true;
            foreach ($children[$current] ?? [] as $next) {
                $stack[] = $next;
            }
        }

        return false;
    }
}
