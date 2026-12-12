<?php

namespace App\Database;

use DateTimeInterface;
use Illuminate\Database\PostgresConnection;

/**
 * Custom PostgreSQL connection for Supabase Supavisor pooler.
 *
 * When PDO::ATTR_EMULATE_PREPARES => true is enabled, Laravel's base
 * Connection::prepareBindings() converts booleans to integers (0/1),
 * which PostgreSQL rejects for boolean columns. Mapping booleans to
 * 'true'/'false' strings keeps emulated prepares 100% compatible.
 */
class SupabasePostgresConnection extends PostgresConnection
{
    public function prepareBindings(array $bindings)
    {
        $grammar = $this->getQueryGrammar();

        foreach ($bindings as $key => $value) {
            if ($value instanceof DateTimeInterface) {
                $bindings[$key] = $value->format($grammar->getDateFormat());
            } elseif (is_bool($value)) {
                $bindings[$key] = $value ? 'true' : 'false';
            }
        }

        return $bindings;
    }
}
