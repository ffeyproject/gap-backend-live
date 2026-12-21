<?php

use yii\db\Migration;

class m261221_120000_index_empty_inspecting_stock extends Migration
{
    public function up()
    {
        $this->execute("CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_gj_empty_inspecting_created
            ON trn_gudang_jadi (created_at, wo_id, id)
            WHERE status = 1 AND (id_from IS NULL OR id_from = 0)
              AND COALESCE(TRIM(qr_code), '') = ''");
        $this->execute("CREATE INDEX CONCURRENTLY IF NOT EXISTS idx_opname_pcs_gj_with_qr
            ON trn_gudang_jadi_opname_pcs (id_trn_gudang_jadi)
            WHERE qr_code IS NOT NULL AND qr_code <> ''");
    }

    public function down()
    {
        $this->execute('DROP INDEX CONCURRENTLY IF EXISTS idx_opname_pcs_gj_with_qr');
        $this->execute('DROP INDEX CONCURRENTLY IF EXISTS idx_gj_empty_inspecting_created');
    }
}
