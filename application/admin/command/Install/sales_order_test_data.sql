-- 销售订单测试数据（销售账号 sale1 / 密码 123456）
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

SET @sales_id = (SELECT `id` FROM `fa_sales` WHERE `username` = 'sale1' LIMIT 1);
SET @product_id = (SELECT `id` FROM `fa_product` WHERE `status` = 'normal' ORDER BY `id` ASC LIMIT 1);
SET @channel_id = (SELECT `id` FROM `fa_channel` WHERE `sales_id` = @sales_id AND `status` = 'normal' ORDER BY `id` ASC LIMIT 1);
SET @insurance_id = (SELECT `insurance_company_id` FROM `fa_product` WHERE `id` = @product_id LIMIT 1);
SET @now = UNIX_TIMESTAMP();

DELETE FROM `fa_order` WHERE `sales_id` = @sales_id AND `order_sn` LIKE 'TEST%';

INSERT INTO `fa_order` (
  `order_sn`, `sales_id`, `channel_id`, `product_id`, `amount`, `commission`, `status`,
  `owner_name`, `id_number`, `phone`, `plate_no`, `vehicle_brand`, `vehicle_model`, `usage_type`,
  `vin`, `engine_no`, `register_date`, `invoice_amount`, `tax_amount`, `channel_address`,
  `insurance_company_id`, `need_invoice`, `service_fee`, `contract_start_time`, `contract_term`,
  `remark`, `payment_platform`, `payment_arrival_date`, `payment_confirm_time`,
  `paytime`, `completetime`, `createtime`, `updatetime`
) VALUES
('TEST20260529001', @sales_id, IFNULL(@channel_id, 0), IFNULL(@product_id, 0), 8800.00, 880.00, 'payment_confirmed',
 '张三', '510101199001011234', '13800138001', '川A12345', '大众', '帕萨特', 'commercial',
 'LSVAM4187C2184841', 'EA888123456', '2020-06-15', 185000.00, 16371.68, '成都市武侯区测试路1号',
 IFNULL(@insurance_id, 0), 1, 8800.00, @now - 86400 * 30, 1, '测试订单-财务确认收款', '银行转账', DATE(FROM_UNIXTIME(@now - 86400 * 5)), @now - 86400 * 5,
 @now - 86400 * 5, @now - 86400 * 5, @now - 86400 * 6, @now),

('TEST20260529002', @sales_id, 0, IFNULL(@product_id, 0), 12000.00, 0.00, 'rejected',
 '李四', '510101199002022345', '13800138002', '川A67890', '丰田', '凯美瑞', 'non_commercial',
 'JTDBU4FE9C3012345', '2AR1234567', '2019-03-20', 220000.00, 19469.03, '',
 IFNULL(@insurance_id, 0), 0, 12000.00, @now - 86400 * 60, 2, '测试订单-未通过', '', NULL, NULL,
 NULL, NULL, @now - 86400 * 12, @now),

('TEST20260529003', @sales_id, IFNULL(@channel_id, 0), IFNULL(@product_id, 0), 5600.00, 0.00, 'approved',
 '王五', '510101199003033456', '13800138003', '川B11111', '本田', '雅阁', 'commercial',
 'LHGCP26708A123456', 'K20A123456', '2021-08-01', 168000.00, 14867.26, '成都市锦江区测试路2号',
 IFNULL(@insurance_id, 0), 1, 5600.00, @now + 86400, 1, '测试订单-已通过待确认收款', '', NULL, NULL,
 NULL, NULL, @now - 86400, @now),

('TEST20260529004', @sales_id, 0, IFNULL(@product_id, 0), 9800.00, 0.00, 'refunded',
 '赵六', '510101199004044567', '13800138004', '川C22222', '宝马', '320Li', 'non_commercial',
 'LBV3M4105KMA12345', 'B48B20A123', '2018-11-11', 320000.00, 28318.58, '',
 IFNULL(@insurance_id, 0), 0, 9800.00, @now - 86400 * 90, 3, '测试订单-已退单', '', NULL, NULL,
 NULL, NULL, @now - 86400 * 20, @now),

('TEST20260529005', @sales_id, 0, IFNULL(@product_id, 0), 6600.00, 0.00, 'pending',
 '钱七', '510101199005055678', '13800138005', '川D33333', '奥迪', 'A4L', 'commercial',
 'WAUZZZ8K9KA123456', 'DKW123456', '2022-01-10', 280000.00, 24778.76, '',
 IFNULL(@insurance_id, 0), 0, 6600.00, @now + 86400 * 7, 1, '测试订单-待审核', '', NULL, NULL,
 NULL, NULL, @now - 3600, @now);

SET FOREIGN_KEY_CHECKS = 1;
