<?php

declare(strict_types=1);

namespace Escritorio\Support;

use Escritorio\Llm\ProviderFactory;
use Escritorio\Office\EventStore;
use Escritorio\Office\Office;

/** Ponto único de montagem (terminal, worker e web usam o mesmo caminho). */
final class App
{
    public const JOB_ID_REGEX = '/^\d{8}-\d{6}-[0-9a-f]{6}$/';

    private static ?EventStore $events = null;

    public static function root(): string
    {
        return dirname(__DIR__, 2);
    }

    public static function boot(): void
    {
        Env::load(self::root() . '/.env');
    }

    public static function events(): EventStore
    {
        return self::$events ??= new EventStore(self::root() . '/storage/escritorio.sqlite');
    }

    public static function office(string $id = 'dev'): Office
    {
        return Office::load(self::root() . '/config/escritorios', $id, new ProviderFactory(), self::events(), self::root() . '/workspace');
    }
}
