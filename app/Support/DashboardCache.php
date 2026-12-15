<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Gestion de la version du cache du tableau de bord.
 *
 * Les statistiques sont mises en cache sous une clé incluant un numéro de
 * version. Toute mutation métier incrémente cette version, ce qui invalide
 * l'ensemble des variantes (dates, filtres) sans vider tout le cache de
 * l'application (contrairement à Cache::flush()).
 */
class DashboardCache
{
    private const VERSION_KEY = 'dashboard_stats_version';

    public static function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }

    public static function key(string $suffix = ''): string
    {
        return 'dashboard_stats_v' . self::version() . ($suffix !== '' ? '_' . $suffix : '');
    }

    public static function invalidate(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
    }
}
