<?php
/**
 * TapTapos — Send push notification to all subscribers of a store.
 * Called internally after order creation; not a public endpoint.
 */

function tt_send_push(int $store_id, string $title, string $body, array $extra = []): void {
    global $CONFIG;
    if (empty($CONFIG['vapid']['public_key'])) return;

    try {
        $auth = [
            'VAPID' => [
                'subject'    => $CONFIG['vapid']['subject'],
                'publicKey'  => $CONFIG['vapid']['public_key'],
                'privateKey' => $CONFIG['vapid']['private_key'],
            ],
        ];
        $webPush = new \Minishlink\WebPush\WebPush($auth, ['TTL' => 86400, 'urgency' => 'high']);

        $db = tt_db();

        // Get store branding for notification
        $sst = $db->prepare('SELECT store_name, logo_url FROM stores WHERE id = ?');
        $sst->execute([$store_id]);
        $store = $sst->fetch();
        $store_name = $store ? $store['store_name'] : 'TapTapos';
        $logo_url = ($store && $store['logo_url']) ? $store['logo_url'] : '/icon-192x192.png';

        $stmt = $db->prepare('SELECT endpoint, auth_key, p256dh_key FROM push_subscriptions WHERE store_id = ?');
        $stmt->execute([$store_id]);
        $subs = $stmt->fetchAll();

        if (!$subs) return;

        $payload = json_encode(array_merge([
            'title' => $store_name . ' — ' . $title,
            'body'  => $body,
            'icon'  => $logo_url,
            'badge' => $logo_url,
            'vibrate' => [100, 80, 100],
        ], $extra));

        foreach ($subs as $s) {
            $sub = \Minishlink\WebPush\Subscription::create([
                'endpoint' => $s['endpoint'],
                'authToken' => $s['auth_key'],
                'contentEncoding' => 'aesgcm',
                'publicKey' => $s['p256dh_key'],
            ]);
            $webPush->queueNotification($sub, $payload);
        }

        foreach ($webPush->flush() as $report) {
            if (!$report->isSuccess()) {
                $endpoint = $report->getEndpoint();
                $db->prepare('DELETE FROM push_subscriptions WHERE endpoint = ?')
                   ->execute([$endpoint]);
            }
        }
    } catch (Throwable $e) {
        error_log('[TapTapos Push] ' . $e->getMessage());
    }
}
