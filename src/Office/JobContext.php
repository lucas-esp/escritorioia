<?php

declare(strict_types=1);

namespace Escritorio\Office;

/** O que todos os agentes de um mesmo job compartilham. */
final class JobContext
{
    public function __construct(
        public readonly string $jobId,
        public readonly Workspace $workspace,
        public readonly EventStore $events,
    ) {}
}
