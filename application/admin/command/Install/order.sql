-- 统一订单表（销售/渠道共用，新环境请执行本文件）
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `fa_order` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `order_sn` varchar(32) NOT NULL DEFAULT '' COMMENT '订单号',
  `sales_id` int unsigned NOT NULL DEFAULT '0' COMMENT '销售ID',
  `channel_id` int unsigned NOT NULL DEFAULT '0' COMMENT '渠道ID，0表示无渠道',
  `product_id` int unsigned NOT NULL DEFAULT '0' COMMENT '产品ID',
  `amount` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '订单金额',
  `commission` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '佣金金额',
  `status` enum('pending','approved','payment_confirmed','rejected','refunded') NOT NULL DEFAULT 'pending' COMMENT '状态',
  `owner_name` varchar(50) NOT NULL DEFAULT '' COMMENT '车主姓名',
  `id_number` varchar(30) NOT NULL DEFAULT '' COMMENT '证件号码',
  `phone` varchar(20) NOT NULL DEFAULT '' COMMENT '联系电话',
  `plate_no` varchar(20) NOT NULL DEFAULT '' COMMENT '车牌号',
  `vehicle_brand` varchar(50) NOT NULL DEFAULT '' COMMENT '车辆品牌',
  `vehicle_model` varchar(50) NOT NULL DEFAULT '' COMMENT '车辆型号',
  `usage_type` enum('commercial','non_commercial') NOT NULL DEFAULT 'commercial' COMMENT '使用性质',
  `vin` varchar(30) NOT NULL DEFAULT '' COMMENT '车架号',
  `engine_no` varchar(30) NOT NULL DEFAULT '' COMMENT '发动机号',
  `register_date` date DEFAULT NULL COMMENT '注册日期',
  `invoice_amount` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '购车发票金额',
  `tax_amount` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '购置税金额',
  `channel_address` varchar(255) NOT NULL DEFAULT '' COMMENT '渠道地址',
  `insurance_company_id` int unsigned NOT NULL DEFAULT '0' COMMENT '保险公司ID',
  `need_invoice` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '是否开票:0否1是',
  `service_fee` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '合同服务费用',
  `contract_start_time` bigint DEFAULT NULL COMMENT '合同生效时间',
  `contract_term` tinyint unsigned NOT NULL DEFAULT '1' COMMENT '合同期限(年)',
  `images` text COMMENT '影像资料',
  `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
  `payment_platform` varchar(50) NOT NULL DEFAULT '' COMMENT '收款平台',
  `payment_arrival_date` date DEFAULT NULL COMMENT '到账日期',
  `payment_confirm_time` bigint DEFAULT NULL COMMENT '财务确认时间',
  `refund_amount` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '退单金额',
  `refund_time` bigint DEFAULT NULL COMMENT '退单时间',
  `refund_admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '退单操作人',
  `contract_voided` tinyint unsigned NOT NULL DEFAULT '0' COMMENT '合同是否作废:0否1是',
  `supplement_insurance_company_id` int unsigned NOT NULL DEFAULT '0' COMMENT '补充保险公司ID',
  `supplement_purchase_amount` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '补充保险购买金额',
  `supplement_insurance_images` text COMMENT '补充保险影像资料',
  `supplement_time` bigint DEFAULT NULL COMMENT '补充资料时间',
  `supplement_admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '补充资料操作人',
  `paytime` bigint DEFAULT NULL COMMENT '支付时间',
  `completetime` bigint DEFAULT NULL COMMENT '完成时间',
  `createtime` bigint DEFAULT NULL COMMENT '创建时间',
  `updatetime` bigint DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_sn` (`order_sn`),
  KEY `sales_id` (`sales_id`),
  KEY `channel_id` (`channel_id`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='订单表';

-- 旧环境迁移：若存在 fa_sales_order 可执行
-- RENAME TABLE `fa_sales_order` TO `fa_order`;

SET FOREIGN_KEY_CHECKS = 1;
