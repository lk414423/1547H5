-- 销售提现测试数据（销售账号 sale1 / 密码 123456）
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 佣金余额：剩余5000，冻结200，已提现1000，总获得6200
UPDATE `fa_sales` SET
  `order_count` = 12,
  `sales_amount` = 122100.00,
  `remain_commission` = 5000.00,
  `total_commission` = 6200.00,
  `withdrawn_commission` = 1000.00,
  `frozen_commission` = 200.00
WHERE `username` = 'sale1';

SET @sales_id = (SELECT `id` FROM `fa_sales` WHERE `username` = 'sale1' LIMIT 1);
SET @now = UNIX_TIMESTAMP();

DELETE FROM `fa_sales_withdraw` WHERE `sales_id` = @sales_id AND `remark` LIKE '测试%';
DELETE FROM `fa_sales_commission_log` WHERE `sales_id` = @sales_id AND `reason` LIKE '测试%';
DELETE FROM `fa_order` WHERE `sales_id` = @sales_id AND `order_sn` LIKE 'TEST%';
DELETE FROM `fa_sales_bank_card` WHERE `sales_id` = @sales_id AND `real_name` = '张三';

INSERT INTO `fa_order` (`order_sn`, `sales_id`, `channel_id`, `product_id`, `amount`, `commission`, `status`, `remark`, `paytime`, `createtime`, `updatetime`) VALUES
('TEST20260529001', @sales_id, 0, 0, 8800.00, 880.00, 'payment_confirmed', '测试订单', @now - 432000, @now, @now),
('TEST20260529002', @sales_id, 0, 0, 12000.00, 1200.00, 'payment_confirmed', '测试订单', @now - 259200, @now, @now),
('TEST20260529003', @sales_id, 0, 0, 5600.00, 560.00, 'payment_confirmed', '测试订单', @now - 86400, @now, @now);

INSERT INTO `fa_sales_commission_log` (`sales_id`, `product_id`, `type`, `money`, `before`, `after`, `reason`, `createtime`) VALUES
(@sales_id, 0, 'earn', 880.00, 0.00, 880.00, '测试-订单佣金 TEST20260529001', @now - 3600),
(@sales_id, 0, 'earn', 1200.00, 880.00, 2080.00, '测试-订单佣金 TEST20260529002', @now - 3600),
(@sales_id, 0, 'earn', 560.00, 2080.00, 2640.00, '测试-订单佣金 TEST20260529003', @now - 3600),
(@sales_id, 0, 'withdraw', -500.00, 5000.00, 4500.00, '测试-提现', @now - 3600),
(@sales_id, 0, 'withdraw', -500.00, 4500.00, 4000.00, '测试-提现', @now - 3600),
(@sales_id, 0, 'refund', 500.00, 4000.00, 4500.00, '测试-提现失败退回', @now - 3600);

INSERT INTO `fa_sales_bank_card` (`sales_id`, `real_name`, `bank_name`, `branch_name`, `card_no`, `is_default`, `createtime`, `updatetime`) VALUES
(@sales_id, '张三', '中国银行', '成都支行', '6222021234567890123', 1, @now, @now),
(@sales_id, '张三', '工商银行', '锦江支行', '6228481234567890123', 0, @now, @now);

INSERT INTO `fa_sales_withdraw` (`sales_id`, `bank_card_id`, `amount`, `real_name`, `bank_name`, `branch_name`, `card_no`, `status`, `remark`, `createtime`, `updatetime`) VALUES
(@sales_id, 0, 1000.00, '张三', '中国银行', '成都支行', '6222021234567890123', 'approved', '测试-历史已通过', @now - 864000, @now - 777600);

SET FOREIGN_KEY_CHECKS = 1;
