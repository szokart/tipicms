<?php

declare(strict_types=1);

namespace Tests\Unit;

use PDO;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Tipi\Module\Newsletter\DeliveryQueue;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class NewsletterQueueTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('Test wymaga pdo_sqlite.');
        }
        require_once dirname(__DIR__, 2) . '/sky/core/db.php';
        $this->db = new PDO('sqlite::memory:');
        (new ReflectionProperty(\Db::class, 'connection'))->setValue(null, $this->db);
        (new ReflectionProperty(\Db::class, 'config'))->setValue(null, ['host' => 'test', 'prefix' => '']);
        $this->db->exec("CREATE TABLE newsletter_campaigns (id INTEGER, status TEXT);
            CREATE TABLE newsletter_subscribers (id INTEGER, email TEXT, status TEXT);
            CREATE TABLE newsletter_queue_items (
                id INTEGER, campaign_id INTEGER, subscriber_id INTEGER, email TEXT, status TEXT,
                attempts INTEGER, locked_at TEXT, last_error TEXT
            );
            INSERT INTO newsletter_campaigns VALUES (1, 'queued');
            INSERT INTO newsletter_subscribers VALUES (7, 'a@example.org', 'active');
            INSERT INTO newsletter_queue_items VALUES (9, 1, 7, 'a@example.org', 'pending', 0, NULL, NULL);");
    }

    public function testSecondWorkerCannotClaimSameItem(): void
    {
        self::assertTrue(DeliveryQueue::claim(9));
        self::assertFalse(DeliveryQueue::claim(9));
        self::assertTrue(DeliveryQueue::canDeliver(9));
        $row = \Db::fetch(\Db::query('SELECT attempts FROM newsletter_queue_items'));
        self::assertSame(1, $row['attempts'] ?? null);
    }

    public function testUnsubscribeAfterSelectionCancelsDelivery(): void
    {
        self::assertTrue(DeliveryQueue::claim(9));
        $this->db->exec("UPDATE newsletter_subscribers SET status = 'unsubscribed'");
        self::assertFalse(DeliveryQueue::canDeliver(9));
        DeliveryQueue::refreshCampaign(1);
        $row = \Db::fetch(\Db::query('SELECT status FROM newsletter_campaigns'));
        self::assertSame('cancelled', $row['status'] ?? null);
    }

    public function testManualAddressRespectsUnsubscribe(): void
    {
        $this->db->exec("UPDATE newsletter_queue_items SET subscriber_id = NULL;
            UPDATE newsletter_subscribers SET status = 'unsubscribed'");
        self::assertTrue(DeliveryQueue::claim(9));
        self::assertFalse(DeliveryQueue::canDeliver(9));
    }

    public function testDeletedSubscriberIsNotTreatedAsManualAddress(): void
    {
        $this->db->exec('DELETE FROM newsletter_subscribers');
        self::assertTrue(DeliveryQueue::claim(9));
        self::assertFalse(DeliveryQueue::canDeliver(9));
    }
}
