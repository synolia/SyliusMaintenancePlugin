<?php

declare(strict_types=1);

namespace Tests\Synolia\SyliusMaintenancePlugin\PHPUnit;

use PHPUnit\Framework\Attributes\DataProvider;

final class MaintenanceByFileTest extends AbstractWebTestCase
{
    public function testMaintenanceEnabledWhenFileExist(): void
    {
        $this->configurationFileManager->createMaintenanceFile([]);
        self::$client->request('GET', '/en_US/');

        $this->assertSiteIsInMaintenance();
    }

    #[DataProvider('listOfIps')]
    public function testMaintenanceFileWithIp(array $ips, bool $maintenance): void
    {
        $this->configurationFileManager->createMaintenanceFile([
            'ips' => $ips,
        ]);

        self::$client->request('GET', '/en_US/');

        if ($maintenance) {
            $this->assertSiteIsInMaintenance();
        } else {
            $this->assertSiteIsUp();
        }
    }

    public function testMaintenanceFileWithMessage(): void
    {
        $message = 'Maintenance custom message.';
        $this->configurationFileManager->createMaintenanceFile([
            'custom_message' => $message,
        ]);

        self::$client->request('GET', '/en_US/');

        $this->assertSiteIsInMaintenance($message);
    }

    public function testMaintenanceFileWithNumericMessage(): void
    {
        // Dumped as "custom_message: 42", which YAML reads back as an integer
        $this->configurationFileManager->createMaintenanceFile([
            'custom_message' => 42,
        ]);

        self::$client->request('GET', '/en_US/');

        $this->assertSiteIsInMaintenance('42');
    }

    #[DataProvider('listOfNonStringTokens')]
    public function testMaintenanceFileWithNonStringToken(
        ?int $configurationToken,
        string $token,
        bool $maintenance,
    ): void {
        // Dumped as "token: 123" or "token: null", which YAML reads back as an integer or null
        $this->configurationFileManager->createMaintenanceFile([
            'token' => $configurationToken,
        ]);

        self::$client->request('GET', '/en_US/', ['synolia_maintenance_token' => $token]);

        if ($maintenance) {
            $this->assertSiteIsInMaintenance();
        } else {
            $this->assertSiteIsUp();
        }
    }

    #[DataProvider('generateDates')]
    public function testMaintenanceFileWithScheduler(
        ?\DateTime $startDate,
        ?\DateTime $endDate,
        bool $maintenance,
    ): void {
        $scheduler = [];
        if ($startDate instanceof \DateTime) {
            $scheduler['start_date'] = $startDate->format('Y-m-d H:i:s');
        }
        if ($endDate instanceof \DateTime) {
            $scheduler['end_date'] = $endDate->format('Y-m-d H:i:s');
        }

        $this->configurationFileManager->createMaintenanceFile([
            'scheduler' => $scheduler,
        ]);

        self::$client->request('GET', '/en_US/');

        if ($maintenance) {
            $this->assertSiteIsInMaintenance();
        } else {
            $this->assertSiteIsUp();
        }
    }

    public static function listOfIps(): \Generator
    {
        // ips[], isInMaintenance
        yield [['127.0.0.1'], false];
        yield [['10.0.0.1', '127.0.0.1'], false];
        yield [['127.0.0.1', '10.0.0.1'], false];
        yield [['123.123.123.123'], true];
        yield [['123.123.123.123', '10.0.0.1'], true];
    }

    public static function listOfNonStringTokens(): \Generator
    {
        // configurationToken, token, isInMaintenance
        yield 'numeric token, same token in the request' => [123, '123', false];
        yield 'numeric token, another token in the request' => [123, '124', true];
        yield 'token without value, empty token in the request' => [null, '', true];
    }

    public static function generateDates(): \Generator
    {
        // ?\DateTime $startDate, ?\DateTime $endDate, bool $maintenance
        yield 'Maintenance already ended' => [null, (new \DateTime())->modify('-1 day'), false];
        yield 'Maintenance end tomorrow' => [null, (new \DateTime())->modify('+1 day'), true];
        yield 'Maintenance interval ended' => [(new \DateTime())->modify('-10 day'), (new \DateTime())->modify('-1 day'), false];
        yield 'Maintenance interval not stated' => [(new \DateTime())->modify('+1 day'), (new \DateTime())->modify('+2 day'), false];
        yield 'Maintenance in date interval' => [(new \DateTime())->modify('-10 day'), (new \DateTime())->modify('+1 day'), true];
        yield 'Maintenance in the futur' => [(new \DateTime())->modify('+1 day'), null, false];
        yield 'Maintenance already start' => [(new \DateTime())->modify('-1 day'), null, true];

        yield 'Maintenance ended 1 hour ago' => [null, (new \DateTime())->modify('-1 hour'), false];
        yield 'Maintenance end in 1 hour' => [null, (new \DateTime())->modify('+1 hour'), true];
        yield 'Maintenance interval in hours ended' => [(new \DateTime())->modify('-10 hour'), (new \DateTime())->modify('-1 hour'), false];
        yield 'Maintenance interval in hours not stated' => [(new \DateTime())->modify('+1 hour'), (new \DateTime())->modify('+2 hour'), false];
        yield 'Maintenance in hours interval' => [(new \DateTime())->modify('-10 hour'), (new \DateTime())->modify('+1 hour'), true];
        yield 'Maintenance in 1 hour' => [(new \DateTime())->modify('+1 hour'), null, false];
        yield 'Maintenance started 1 hour ago' => [(new \DateTime())->modify('-1 hour'), null, true];
    }
}
