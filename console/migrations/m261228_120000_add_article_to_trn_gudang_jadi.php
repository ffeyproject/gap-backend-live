<?php

use yii\db\Migration;

class m261228_120000_add_article_to_trn_gudang_jadi extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%trn_gudang_jadi}}', 'article', $this->string(255));

        // Regular inspecting has its own MO, which may differ from the WO's MO.
        $this->execute(<<<'SQL'
UPDATE {{%trn_gudang_jadi}} AS stock
SET article = mo.article
FROM {{%inspecting_item}} AS item
JOIN {{%trn_inspecting}} AS receipt ON receipt.id = item.inspecting_id
JOIN {{%trn_mo}} AS mo ON mo.id = receipt.mo_id
WHERE stock.source = 1 AND stock.id_from = item.id
  AND (stock.trans_from = 'INS'
       OR (stock.trans_from IS NULL AND stock.source_ref = receipt.no))
  AND mo.article IS NOT NULL
SQL
        );

        // MKL BJ and legacy packing records use the MO linked to the received WO.
        $this->execute(<<<'SQL'
UPDATE {{%trn_gudang_jadi}} AS stock
SET article = mo.article
FROM {{%trn_wo}} AS wo
JOIN {{%trn_mo}} AS mo ON mo.id = wo.mo_id
WHERE stock.source = 1 AND stock.wo_id = wo.id
  AND stock.article IS NULL AND mo.article IS NOT NULL
SQL
        );
    }

    public function safeDown()
    {
        $this->dropColumn('{{%trn_gudang_jadi}}', 'article');
    }
}
