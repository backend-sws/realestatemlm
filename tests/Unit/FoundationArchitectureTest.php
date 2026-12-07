<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\PlotStatus;
use App\Exceptions\BusinessRuleException;
use App\Traits\HasStatusTransitions;
use App\Traits\NormalizesContact;
use App\Traits\PreventsCircularHierarchy;
use PHPUnit\Framework\TestCase;

class FoundationArchitectureTest extends TestCase
{
    public function test_contact_normalization_handles_indian_mobiles_and_emails(): void
    {
        $helper = new class
        {
            use NormalizesContact;

            public function mobile(?string $mobile): ?string
            {
                return $this->normalizeMobile($mobile);
            }

            public function email(?string $email): ?string
            {
                return $this->normalizeEmail($email);
            }
        };

        $this->assertSame('9876543210', $helper->mobile('+91 98765-43210'));
        $this->assertSame('9876543210', $helper->mobile('09876543210'));
        $this->assertSame('buyer@example.com', $helper->email('  Buyer@Example.COM '));
        $this->assertNull($helper->email('   '));
    }

    public function test_circular_hierarchy_and_self_sponsorship_are_blocked(): void
    {
        $guard = new class
        {
            use PreventsCircularHierarchy;

            /**
             * @param  array<int, ?int>  $map
             */
            public function validate(int $associateId, ?int $sponsorId, array $map): void
            {
                $this->assertNoCircularHierarchy(
                    $associateId,
                    $sponsorId,
                    static fn (int $id): ?int => $map[$id] ?? null,
                );
            }
        };

        $this->expectException(BusinessRuleException::class);
        $guard->validate(10, 10, []);
    }

    public function test_indirect_circular_hierarchy_is_blocked(): void
    {
        $guard = new class
        {
            use PreventsCircularHierarchy;

            /**
             * @param  array<int, ?int>  $map
             */
            public function validate(int $associateId, ?int $sponsorId, array $map): void
            {
                $this->assertNoCircularHierarchy(
                    $associateId,
                    $sponsorId,
                    static fn (int $id): ?int => $map[$id] ?? null,
                );
            }
        };

        // Tree: 1 <- 2 <- 3; attempting to set sponsor of 1 to 3 creates cycle 1 -> 3 -> 2 -> 1
        $map = [
            1 => null,
            2 => 1,
            3 => 2,
        ];

        $this->expectException(BusinessRuleException::class);
        $guard->validate(1, 3, $map);
    }

    public function test_plot_status_transitions_block_invalid_jumps(): void
    {
        $helper = new class
        {
            use HasStatusTransitions;

            public function check(PlotStatus $from, PlotStatus $to): void
            {
                $this->assertCanTransition($from, $to, $from->allowedTransitions(), 'Plot');
            }
        };

        $helper->check(PlotStatus::Available, PlotStatus::Held);

        $this->expectException(BusinessRuleException::class);
        $helper->check(PlotStatus::Available, PlotStatus::SoldRegistered);
    }
}
