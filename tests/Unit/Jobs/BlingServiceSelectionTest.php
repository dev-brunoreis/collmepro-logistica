<?php

namespace Tests\Unit\Jobs;

use App\Jobs\ExtractTrackingJob;
use App\Jobs\SyncInvoiceJob;
use App\Services\CollmeAtacadistaBlingService;
use App\Services\CollmeProBlingService;
use App\Services\SystemMappingService;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Tests\TestCase;

/**
 * The invoice and tracking jobs must use the Bling account that owns the order.
 * Order sources are written by SystemMappingService, so the jobs have to
 * understand exactly those names.
 */
class BlingServiceSelectionTest extends TestCase
{
    public static function jobs(): array
    {
        return [
            'invoice job' => [SyncInvoiceJob::class],
            'tracking job' => [ExtractTrackingJob::class],
        ];
    }

    #[DataProvider('jobs')]
    public function test_atacadista_orders_use_the_atacadista_account(string $jobClass): void
    {
        $source = SystemMappingService::mapLojaIdToSource(205432408);

        $this->assertSame('Atacadista', $source);
        $this->assertInstanceOf(
            CollmeAtacadistaBlingService::class,
            $this->serviceFor($jobClass, $source)
        );
    }

    #[DataProvider('jobs')]
    public function test_legacy_atacadista_source_still_uses_the_atacadista_account(string $jobClass): void
    {
        $this->assertInstanceOf(
            CollmeAtacadistaBlingService::class,
            $this->serviceFor($jobClass, 'Collmepro Atacadista')
        );
    }

    #[DataProvider('jobs')]
    public function test_other_sources_use_the_pro_account(string $jobClass): void
    {
        foreach (['Pro', 'Beauty', 'TikTok', '-'] as $source) {
            $this->assertInstanceOf(
                CollmeProBlingService::class,
                $this->serviceFor($jobClass, $source),
                "Source {$source} should use the Pro account"
            );
        }
    }

    private function serviceFor(string $jobClass, string $source): object
    {
        $method = new ReflectionMethod($jobClass, 'getBlingService');
        $method->setAccessible(true);

        return $method->invoke(new $jobClass(1), $source);
    }
}
