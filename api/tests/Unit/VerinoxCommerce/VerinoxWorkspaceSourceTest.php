<?php

declare(strict_types=1);

namespace Tests\Unit\VerinoxCommerce;

use App\Modules\VerinoxCommerce\Application\Contracts\VerinoxWorkspaceSource;
use App\Modules\VerinoxCommerce\Application\DTOs\VerinoxWorkspaceCollection;
use App\Modules\VerinoxCommerce\Application\DTOs\VerinoxWorkspaceResult;
use App\Modules\VerinoxCommerce\Application\DTOs\VerinoxWorkspaceSection;
use App\Modules\VerinoxCommerce\Infrastructure\Workspace\VerinoxCustomerWorkspaceAssembler;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class VerinoxWorkspaceSourceTest extends TestCase
{
    public function test_mismatched_account_or_section_is_discarded_without_losing_other_data(): void
    {
        $source = $this->createMock(VerinoxWorkspaceSource::class);
        $source->expects($this->exactly(3))->method('read')->with('a')->willReturnOnConsecutiveCalls(
            new VerinoxWorkspaceResult('b', VerinoxWorkspaceSection::Services, [
                ['id' => 's1', 'status' => 'active', 'name' => 'private'],
            ]),
            new VerinoxWorkspaceResult('a', VerinoxWorkspaceSection::Mailboxes, [
                ['address' => 'owner@example.test', 'status' => 'active', 'used_bytes' => 0, 'quota_bytes' => null],
            ]),
            new VerinoxWorkspaceResult('a', VerinoxWorkspaceSection::Services, []),
        );
        $log = $this->createMock(LoggerInterface::class);
        $log->expects($this->exactly(2))->method('warning')->with(
            'verinox.workspace.section_unavailable',
            self::callback(static fn (array $context): bool => array_keys($context) === ['section', 'exception']
                && $context['exception'] === InvalidArgumentException::class),
        );
        $reader = new VerinoxCustomerWorkspaceAssembler(static fn (VerinoxWorkspaceSection $section): VerinoxWorkspaceSource => $source, $log);
        $result = $reader->read('a')->jsonSerialize();

        $unavailable = ['status' => 'unavailable', 'reason_code' => 'source_unavailable', 'items' => []];
        self::assertSame($unavailable, $result['services']);
        self::assertSame($unavailable, $result['invoices']);
        self::assertSame('available', $result['mailboxes']['status']);
        self::assertStringNotContainsString('private', json_encode($result, JSON_THROW_ON_ERROR));
    }

    /** @return iterable<string, array{string, mixed}> */
    public static function malformedFields(): iterable
    {
        yield 'nested private data' => ['number', ['password' => 'private']];
        yield 'object' => ['id', new \stdClass];
        yield 'non-integer' => ['total_minor', 3.5];
        yield 'negative' => ['total_minor', -1];
        yield 'unsafe integer' => ['total_minor', 9_007_199_254_740_992];
        yield 'missing amount' => ['total_minor', null];
        yield 'unsupported currency' => ['currency', 'EUR'];
        yield 'invalid calendar date' => ['due_at', '2027-02-29'];
        yield 'timestamp without zone' => ['paid_at', '2026-12-30T14:00:00'];
        yield 'invalid timestamp' => ['due_at', '2026-12-30T24:00:00Z'];
        yield 'url' => ['pdf_available', 'https://example.test'];
        yield 'unknown key' => ['secret', 'internal'];
        yield 'control characters' => ['status', "open\n"];
        yield 'invalid UTF-8' => ['number', "\xFF"];
    }

    #[DataProvider('malformedFields')]
    public function test_invalid_invoice_fields_never_reach_the_api(string $key, mixed $value): void
    {
        $row = ['id' => '1', 'number' => 'VX', 'status' => 'open', 'currency' => 'TRY', 'total_minor' => 0];
        $row[$key] = $value;
        $this->expectException(InvalidArgumentException::class);
        VerinoxWorkspaceCollection::invoices([$row]);
    }

    public function test_provider_values_round_trip_without_converting_dates_or_money(): void
    {
        $invoice = [
            'id' => '1', 'number' => 'VX-42', 'currency' => 'TRY', 'status' => 'paid',
            'total_minor' => 9_007_199_254_740_991, 'pdf_available' => false,
            'due_at' => '2028-02-29', 'paid_at' => '2028-02-28T23:59:00.000000+03:00',
        ];
        self::assertSame([$invoice], VerinoxWorkspaceCollection::invoices([$invoice])->jsonSerialize()['items']);
    }

    public function test_invalid_mailbox_does_not_become_a_visible_row(): void
    {
        $this->expectException(InvalidArgumentException::class);
        VerinoxWorkspaceCollection::mailboxes([['address' => 'missing-domain', 'status' => 'active']]);
    }

    public function test_service_without_a_stable_identity_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        VerinoxWorkspaceCollection::services([['name' => 'Example', 'status' => 'active']]);
    }
}
