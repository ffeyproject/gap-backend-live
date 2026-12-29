<?php

namespace backend\controllers;

use common\models\User;
use Yii;
use yii\db\Query;
use yii\filters\VerbFilter;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\Response;
use yii\web\UnauthorizedHttpException;

class ChatController extends Controller
{
    const ONLINE_SECONDS = 45;
    const PAGE_SIZE = 50;

    public function behaviors()
    {
        return [
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['sync' => ['POST'], 'send' => ['POST']],
            ],
        ];
    }

    public function beforeAction($action)
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        Yii::$app->response->headers->set('Cache-Control', 'no-store');
        if (Yii::$app->user->isGuest) {
            throw new UnauthorizedHttpException('Silakan masuk kembali.');
        }
        if ((int)Yii::$app->request->post('account') !== (int)Yii::$app->user->id) {
            throw new UnauthorizedHttpException('Muat ulang halaman untuk akun ini.');
        }
        return parent::beforeAction($action);
    }

    private function peerId()
    {
        $id = filter_var(Yii::$app->request->post('peer', 0), FILTER_VALIDATE_INT);
        if ($id === false || $id < 0 || $id === (int)Yii::$app->user->id) {
            throw new BadRequestHttpException('Penerima tidak valid.');
        }
        return $id;
    }

    public function actionSync()
    {
        $me = (int)Yii::$app->user->id;
        $peer = $this->peerId();
        Yii::$app->session->close();
        $db = Yii::$app->db;
        $now = time();
        if (!Yii::$app->request->post('incremental')) {
            $db->createCommand('INSERT INTO chat_presence (user_id, seen_at) VALUES (:me, :now)
                ON CONFLICT (user_id) DO UPDATE SET seen_at = EXCLUDED.seen_at
                WHERE chat_presence.seen_at <= EXCLUDED.seen_at - 12', [':me' => $me, ':now' => $now])->execute();
        }

        $before = (int)Yii::$app->request->post('before');
        $after = (int)Yii::$app->request->post('after');
        $read = (int)Yii::$app->request->post('read');
        $messages = [];
        if ($peer) {
            if ($read > 0) {
                $db->createCommand()->update('chat_message', ['read_at' => $now], [
                    'and', ['sender_id' => $peer, 'recipient_id' => $me, 'read_at' => null], ['<=', 'id', $read],
                ])->execute();
            }
            $query = (new Query())->from('chat_message')->select(['id', 'sender_id', 'body', 'sent_at', 'read_at'])
                ->where(['or', ['sender_id' => $me, 'recipient_id' => $peer],
                    ['sender_id' => $peer, 'recipient_id' => $me]]);
            if ($before > 0) {
                $query->andWhere(['<', 'id', $before]);
            } elseif ($after > 0) {
                $query->andWhere(['>', 'id', $after]);
            }
            $ascending = $after > 0 && !$before;
            $messages = $query->orderBy(['id' => $ascending ? SORT_ASC : SORT_DESC])->limit(self::PAGE_SIZE)->all();
            if (!$ascending) {
                $messages = array_reverse($messages);
            }
        }

        if ($peer && Yii::$app->request->post('incremental')) {
            $contact = (new Query())->from(['u' => User::tableName()])
                ->leftJoin(['p' => 'chat_presence'], 'p.user_id = u.id')
                ->select(['u.id', 'u.full_name', 'u.username', 'p.seen_at'])
                ->where(['u.id' => $peer, 'u.status' => User::STATUS_ACTIVE])->one();
            $result = [
                'messages' => $messages,
                'more' => count($messages) === self::PAGE_SIZE,
                'contacts' => $contact ? [[
                    'id' => $peer,
                    'name' => trim((string)$contact['full_name']) ?: $contact['username'],
                    'online' => $contact['seen_at'] >= $now - self::ONLINE_SECONDS,
                ]] : [],
            ];
            if (Yii::$app->request->post('pending')) {
                $result['readThrough'] = (int)(new Query())->from('chat_message')
                    ->where(['sender_id' => $me, 'recipient_id' => $peer])
                    ->andWhere(['not', ['read_at' => null]])->max('id');
            }
            return $result;
        }

        $unread = (new Query())->from('chat_message')->where(['recipient_id' => $me, 'read_at' => null])
            ->groupBy('sender_id')->select(['total' => 'COUNT(*)', 'sender_id'])->indexBy('sender_id')->column();
        $result = ['unread' => array_sum($unread), 'messages' => $messages,
            'more' => count($messages) === self::PAGE_SIZE];
        if (Yii::$app->request->post('open')) {
            $contacts = $db->createCommand(<<<'SQL'
WITH recent AS (
    SELECT peer, MAX(id) AS last_id FROM (
        SELECT recipient_id AS peer, id FROM chat_message WHERE sender_id = :me
        UNION ALL
        SELECT sender_id AS peer, id FROM chat_message WHERE recipient_id = :me
    ) history GROUP BY peer
)
SELECT u.id, COALESCE(NULLIF(TRIM(u.full_name), ''), u.username) AS name,
       CASE WHEN p.seen_at >= :cutoff THEN 1 ELSE 0 END AS online
FROM {{%user}} u
LEFT JOIN chat_presence p ON p.user_id = u.id
LEFT JOIN recent r ON r.peer = u.id
WHERE u.id <> :me AND u.status = :active
  AND (p.seen_at >= :cutoff OR r.last_id IS NOT NULL OR u.id = :peer)
ORDER BY online DESC, r.last_id DESC NULLS LAST, name
SQL
                , [':me' => $me, ':peer' => $peer, ':active' => User::STATUS_ACTIVE,
                    ':cutoff' => $now - self::ONLINE_SECONDS])->queryAll();
            foreach ($contacts as &$contact) {
                $contact['unread'] = (int)($unread[$contact['id']] ?? 0);
            }
            $result['contacts'] = $contacts;
        }
        return $result;
    }

    public function actionSend()
    {
        $me = (int)Yii::$app->user->id;
        $peer = $this->peerId();
        $body = Yii::$app->request->post('body');
        $key = Yii::$app->request->post('key');
        if (!$peer || !is_string($body) || trim($body) === '' || mb_strlen($body) > 2000
            || !is_string($key) || !preg_match('/^[a-zA-Z0-9-]{10,64}$/D', $key)) {
            throw new BadRequestHttpException('Pesan tidak valid.');
        }
        $db = Yii::$app->db;
        $db->createCommand(<<<'SQL'
INSERT INTO chat_message (sender_id, recipient_id, client_id, body, sent_at)
SELECT :me, u.id, :key, :body, :now FROM {{%user}} u
JOIN chat_presence p ON p.user_id = u.id
WHERE u.id = :peer AND u.status = :active AND p.seen_at >= :cutoff
ON CONFLICT (sender_id, client_id) DO NOTHING
SQL
            , [':me' => $me, ':peer' => $peer, ':active' => User::STATUS_ACTIVE, ':key' => $key,
                ':body' => trim($body), ':now' => time(), ':cutoff' => time() - self::ONLINE_SECONDS])->execute();
        $sent = (new Query())->from('chat_message')->where(['sender_id' => $me, 'recipient_id' => $peer,
            'client_id' => $key, 'body' => trim($body)])->exists();
        return ['sent' => $sent];
    }
}
