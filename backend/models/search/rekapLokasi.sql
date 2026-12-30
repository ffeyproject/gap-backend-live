-- Narrow down rolls before reconstructing their movements.
WITH moves AS (
 SELECT d.moved_id_stok AS id, m.move_code, m.move_date::date AS day,
        m.move_create_at, m.move_locs_code_from AS src, m.move_locs_code_to AS dst
 FROM wms_move_location_dtl d JOIN wms_move_location_mstr m ON m.move_code=d.moved_move_code
), candidates AS (
 SELECT id FROM trn_gudang_jadi WHERE coalesce(locs_code,'')=:loc
 UNION SELECT id FROM moves WHERE coalesce(src,'')=:loc OR coalesce(dst,'')=:loc
), rolls AS (
 SELECT g.*, w.no AS wo FROM candidates c JOIN trn_gudang_jadi g USING(id)
 LEFT JOIN trn_wo w ON w.id=g.wo_id
 WHERE (:roll='' OR g.id::text=:roll) AND (:wo='' OR w.no ILIKE :pattern)
), cuts AS (
 SELECT p.stock_id AS id,p.date::date AS day,p.id AS doc,p.no,sum(i.qty) AS qty
 FROM trn_potong_stock p JOIN trn_potong_stock_item i ON i.potong_stock_id=p.id
 JOIN rolls r ON r.id=p.stock_id WHERE p.status=2
 GROUP BY p.stock_id,p.date,p.id,p.no
), shipments AS (
 SELECT i.stock_id AS id,h.date::date AS day,h.no,h.nama_buyer,i.qty,i.id AS item
 FROM trn_kirim_buyer_header h JOIN trn_kirim_buyer b ON b.header_id=h.id
 JOIN trn_kirim_buyer_item i ON i.kirim_buyer_id=b.id JOIN rolls r ON r.id=i.stock_id
 WHERE h.status=2
), transfers AS (
 SELECT i.stock_id AS id,h.date::date AS day,h.nomor,h.dept_tujuan
 FROM gudang_jadi_mutasi h JOIN gudang_jadi_mutasi_item i ON i.mutasi_id=h.id
 JOIN rolls r ON r.id=i.stock_id WHERE h.status=2
), events AS (
 SELECT r.id, CASE WHEN hasil_pemotongan THEN to_timestamp(created_at)::date ELSE date::date END AS day,
        CASE WHEN hasil_pemotongan THEN 'Hasil potong' WHEN source=1 THEN 'Packing/Inspecting'
             WHEN source=2 THEN 'Makloon proses' WHEN source=3 THEN 'Makloon finish'
             WHEN source=5 THEN 'Beli jadi' WHEN source=4 THEN 'Retur masuk' ELSE 'Stok masuk' END AS kind,
        r.qty+coalesce((SELECT sum(qty) FROM cuts c WHERE c.id=r.id),0) AS delta,
        CASE WHEN hasil_pemotongan THEN note ELSE source_ref END AS ref, 1 AS pcs
 FROM rolls r
 UNION ALL SELECT id,day,'Potong stok',-qty,concat(no,' #',doc),
   CASE WHEN qty_left=0 AND seq=1 THEN -1 ELSE 0 END
 FROM (SELECT c.*,r.qty AS qty_left,row_number() OVER (PARTITION BY c.id ORDER BY c.day DESC,c.doc DESC) AS seq
       FROM cuts c JOIN rolls r USING(id)) cut_rows
 UNION ALL SELECT id,day,'Pengiriman',-qty,concat_ws(' · ',no,nama_buyer),-1 FROM shipments
 UNION ALL SELECT t.id,t.day,'Pindah gudang',-r.qty,concat_ws(' · ',nomor,dept_tujuan),-1
 FROM transfers t JOIN rolls r USING(id)
 UNION ALL
 SELECT r.id,to_timestamp(coalesce(nullif(updated_at,0),created_at))::date,
        CASE status WHEN 5 THEN 'Mutasi ex finish' WHEN 6 THEN 'Pindah gudang'
                    WHEN 7 THEN 'Mutasi processing' ELSE 'Stok keluar' END,-qty, note,-1
 FROM rolls r WHERE status IN (2,5,6,7) AND qty<>0
 AND NOT EXISTS (SELECT 1 FROM shipments s WHERE s.id=r.id)
 AND NOT EXISTS (SELECT 1 FROM transfers t WHERE t.id=r.id)
), ledger AS (
 SELECT e.*,coalesce((
   SELECT m.src FROM moves m WHERE m.id=e.id AND m.day>e.day
   ORDER BY m.day,m.move_create_at,m.move_code LIMIT 1
 ),r.locs_code,'') AS location
 FROM events e JOIN rolls r USING(id)
 UNION ALL
 SELECT m.id,m.day,v.kind,v.sign*(r.qty+coalesce((
   SELECT sum(c.qty) FROM cuts c WHERE c.id=m.id AND c.day>m.day
 ),0)),concat(m.move_code,' · ',m.src,' → ',m.dst),v.sign,coalesce(v.location,'')
 FROM moves m JOIN rolls r USING(id)
 CROSS JOIN LATERAL (VALUES ('Pindah keluar',-1,m.src),('Pindah masuk',1,m.dst)) v(kind,sign,location)
)
SELECT l.*,r.unit,r.wo,r.color,r.status,r.locs_code,r.qty AS current_qty
FROM ledger l JOIN rolls r USING(id)
WHERE location=:loc AND day <= :end
