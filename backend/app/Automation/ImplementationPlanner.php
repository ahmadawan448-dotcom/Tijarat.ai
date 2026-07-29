<?php

declare(strict_types=1);

namespace TijaratAI\Automation;

final class ImplementationPlanner
{
    /** @return list<array{phase:string,focus:string}> */
    public function plan(array $recommendations): array
    {
        $primary = (string) ($recommendations[0]['name'] ?? 'the selected workflow');
        return [
            ['phase' => 'Discovery', 'focus' => 'Map the current process, owners, volumes, exceptions and access readiness.'],
            ['phase' => 'MVP design', 'focus' => 'Define the smallest useful ' . $primary . ' workflow and its success checks.'],
            ['phase' => 'Build and test', 'focus' => 'Configure the workflow, test normal and exception paths, and validate handoffs.'],
            ['phase' => 'Handover and improve', 'focus' => 'Confirm operating ownership, review outcomes and prioritize the next workflow.'],
        ];
    }
}
