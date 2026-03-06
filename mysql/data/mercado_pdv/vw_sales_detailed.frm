TYPE=VIEW
query=select `s`.`id` AS `sale_id`,`s`.`created_at` AS `sale_datetime`,`s`.`total` AS `sale_total`,`s`.`items_count` AS `items_count`,`si`.`id` AS `item_id`,`si`.`barcode` AS `barcode`,`si`.`product_name` AS `product_name`,`si`.`qty` AS `qty`,`si`.`unit_price` AS `unit_price`,`si`.`line_total` AS `line_total` from (`mercado_pdv`.`sales` `s` join `mercado_pdv`.`sale_items` `si` on(`si`.`sale_id` = `s`.`id`))
md5=8f024e1fa8408fdfe547d85bca88178d
updatable=1
algorithm=0
definer_user=root
definer_host=localhost
suid=2
with_check_option=0
timestamp=0001764962317037705
create-version=2
source=SELECT\n  s.id AS sale_id,\n  s.created_at AS sale_datetime,\n  s.total AS sale_total,\n  s.items_count,\n  si.id AS item_id,\n  si.barcode,\n  si.product_name,\n  si.qty,\n  si.unit_price,\n  si.line_total\nFROM sales s\nJOIN sale_items si ON si.sale_id = s.id
client_cs_name=utf8mb4
connection_cl_name=utf8mb4_unicode_ci
view_body_utf8=select `s`.`id` AS `sale_id`,`s`.`created_at` AS `sale_datetime`,`s`.`total` AS `sale_total`,`s`.`items_count` AS `items_count`,`si`.`id` AS `item_id`,`si`.`barcode` AS `barcode`,`si`.`product_name` AS `product_name`,`si`.`qty` AS `qty`,`si`.`unit_price` AS `unit_price`,`si`.`line_total` AS `line_total` from (`mercado_pdv`.`sales` `s` join `mercado_pdv`.`sale_items` `si` on(`si`.`sale_id` = `s`.`id`))
mariadb-version=100432
