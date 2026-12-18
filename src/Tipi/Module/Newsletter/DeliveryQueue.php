<?php

declare(strict_types=1);

namespace Tipi\Module\Newsletter;

final class DeliveryQueue
{
    /** @param list<array<string, mixed>> $recipients */
    public static function enqueue(int $campaignId, array $recipients): bool
    {
        return \Db::transaction(static function () use ($campaignId, $recipients): bool {
            $campaign = \Db::fetch(\Db::query(
                'SELECT status FROM {prefix}newsletter_campaigns WHERE id = ? FOR UPDATE',
                [$campaignId]
            ));
            if (!$campaign || $campaign['status'] === 'sent') {
                return false;
            }

            // Nie odbudowujemy kolejki po rozpoczęciu dostarczania wiadomości.
            $items = \Db::query(
                'SELECT status FROM {prefix}newsletter_queue_items WHERE campaign_id = ? FOR UPDATE',
                [$campaignId]
            );
            if ($items === false) {
                return false;
            }
            foreach (\Db::fetchAll($items) as $item) {
                if (in_array($item['status'], ['processing', 'sent'], true)) {
                    return false;
                }
            }

            if (!\Db::query('DELETE FROM {prefix}newsletter_queue_items WHERE campaign_id = ?', [$campaignId])) {
                return false;
            }
            foreach ($recipients as $recipient) {
                $result = \Db::insert('newsletter_queue_items', [
                    'campaign_id' => $campaignId,
                    'subscriber_id' => $recipient['subscriber_id'] ?? null,
                    'email' => $recipient['email'],
                    'status' => 'pending',
                    'attempts' => 0,
                ]);
                if ($result === false) {
                    return false;
                }
            }
            $data = ['status' => 'queued', 'queued_at' => date('Y-m-d H:i:s'), 'cancelled_at' => null];
            return \Db::update('newsletter_campaigns', $data, ['id' => $campaignId]) !== false;
        });
    }

    public static function claim(int $id): bool
    {
        $statement = \Db::query(
            "UPDATE {prefix}newsletter_queue_items
             SET status = 'processing', locked_at = CURRENT_TIMESTAMP, attempts = attempts + 1
             WHERE id = ? AND status = 'pending'",
            [$id]
        );
        return \Db::rowCount($statement) === 1;
    }

    public static function canDeliver(int $id): bool
    {
        // Ponowny odczyt po przejęciu pozycji uwzględnia wypis w trakcie pracy nad partią.
        $statement = \Db::query(
            "SELECT q.id FROM {prefix}newsletter_queue_items q
             LEFT JOIN {prefix}newsletter_campaigns c ON c.id = q.campaign_id
             LEFT JOIN {prefix}newsletter_subscribers s ON s.email = q.email
             WHERE q.id = ? AND q.status = 'processing'
               AND (q.campaign_id IS NULL OR c.status IN ('sending', 'queued'))
               AND ((q.subscriber_id IS NULL AND s.id IS NULL)
                    OR (s.status = 'active' AND (q.subscriber_id IS NULL OR s.id = q.subscriber_id)))",
            [$id]
        );
        if ($statement !== false && \Db::fetch($statement)) {
            return true;
        }

        $failed = $statement === false;
        \Db::query(
            "UPDATE {prefix}newsletter_queue_items SET status = ?, last_error = ?
             WHERE id = ? AND status = 'processing'",
            [
                $failed ? 'failed' : 'cancelled',
                $failed ? 'Błąd weryfikacji odbiorcy.' : 'Nieaktywny odbiorca, zmieniony adres lub anulowana kampania.',
                $id,
            ]
        );
        return false;
    }

    public static function refreshCampaign(int $id): void
    {
        if ($id <= 0) {
            return;
        }
        \Db::query(
            "UPDATE {prefix}newsletter_campaigns SET status = (
                SELECT CASE
                    WHEN COUNT(*) = 0 THEN 'draft'
                    WHEN SUM(CASE WHEN status IN ('processing','pending','failed') THEN 1 ELSE 0 END) > 0
                        THEN CASE WHEN SUM(CASE WHEN status IN ('processing','sent') THEN 1 ELSE 0 END) > 0
                            THEN 'sending' ELSE 'queued' END
                    WHEN SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) > 0 THEN 'sent'
                    ELSE 'cancelled' END
                FROM {prefix}newsletter_queue_items WHERE campaign_id = ?
            ) WHERE id = ? AND status IN ('queued','sending')",
            [$id, $id]
        );
    }
}
