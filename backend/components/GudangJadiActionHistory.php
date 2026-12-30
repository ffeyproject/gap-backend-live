<?php

namespace backend\components;

use common\models\ar\TrnGudangJadi;
use Yii;
use yii\helpers\Json;
use yii\db\Query;

class GudangJadiActionHistory
{
    const TABLE = 'gudang_jadi_action_history';
    const LABELS = [
        'set-stock' => 'Set Sebagai Stock',
        'mutasi-ex-finish' => 'Mutasi Ke GD Ex Finish',
        'mutasi-processing' => 'Mutasi Ke Processing',
        'set-stock-keluar' => 'Set Sebagai Stock Keluar',
        'set-out-empty-inspecting' => 'Set Out ID Inspecting Kosong',
    ];

    private $items = [];

    public function lockStock($id)
    {
        // Read the status only after any concurrent stock update has finished.
        return TrnGudangJadi::findBySql('SELECT * FROM trn_gudang_jadi WHERE id=:id FOR UPDATE',
            [':id'=>$id])->one();
    }

    public function record(TrnGudangJadi $stock, $before)
    {
        $this->items[$stock->id] = [
            'from'=>(int)$before, 'to'=>(int)$stock->status,
            'location'=>$stock->locs_code, 'qty'=>$stock->qty, 'unit'=>$stock->unit,
        ];
    }

    public function save($action, $reference = null)
    {
        if (!$this->items) {
            return;
        }
        $user = Yii::$app->user;
        Yii::$app->db->createCommand()->insert(self::TABLE, [
            'created_at'=>time(), 'user_id'=>$user->id, 'username'=>$user->identity->username,
            'action'=>$action, 'reference'=>$reference,
            'items'=>$this->items,
        ])->execute();
    }

    public static function search($filters)
    {
        $query = (new Query())->from(self::TABLE)->orderBy(['id'=>SORT_DESC]);
        if ($filters['stock'] !== '') {
            // An empty object matches the snapshot under exactly this stock ID.
            $query->andWhere('items @> CAST(:item AS jsonb)', [
                ':item'=>Json::encode((object)[$filters['stock']=>(object)[]]),
            ]);
        }
        return $query->andFilterWhere(['action'=>$filters['action']])
            ->andFilterWhere(['ilike','username',$filters['username']]);
    }
}
