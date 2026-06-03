-- 销售银行卡表
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `fa_sales_bank_card` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `sales_id` int unsigned NOT NULL DEFAULT '0' COMMENT '销售ID',
  `real_name` varchar(50) NOT NULL DEFAULT '' COMMENT '姓名',
  `bank_name` varchar(100) NOT NULL DEFAULT '' COMMENT '开户行',
  `branch_name` varchar(100) NOT NULL DEFAULT '' COMMENT '支行',
  `card_no` varchar(30) NOT NULL DEFAULT '' COMMENT '银行卡号',
  `is_default` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否默认:0否1是',
  `createtime` bigint DEFAULT NULL COMMENT '创建时间',
  `updatetime` bigint DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `sales_id` (`sales_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='销售银行卡';

SET FOREIGN_KEY_CHECKS = 1;
