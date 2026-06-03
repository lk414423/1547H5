-- 合同与产品管理模块（需先执行 partner_base.sql）
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `fa_contract` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `name` varchar(100) NOT NULL DEFAULT '' COMMENT '合同名称',
  `service_fee` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '合同服务费用',
  `createtime` bigint DEFAULT NULL COMMENT '创建时间',
  `updatetime` bigint DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='合同表';

CREATE TABLE IF NOT EXISTS `fa_product` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `name` varchar(100) NOT NULL DEFAULT '' COMMENT '产品名称',
  `thumb` varchar(255) NOT NULL DEFAULT '' COMMENT '产品缩略图',
  `contract_id` int unsigned NOT NULL DEFAULT '0' COMMENT '关联合同ID',
  `service_fee` decimal(12,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '合同服务费用',
  `insurance_company_id` int unsigned NOT NULL DEFAULT '0' COMMENT '关联保险公司ID',
  `insurance_commission_rate` decimal(5,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '保险佣金比例(%)',
  `images` text COMMENT '产品轮播图',
  `content` mediumtext COMMENT '产品详情',
  `weigh` int NOT NULL DEFAULT '0' COMMENT '权重',
  `status` enum('normal','hidden') NOT NULL DEFAULT 'normal' COMMENT '状态',
  `createtime` bigint DEFAULT NULL COMMENT '创建时间',
  `updatetime` bigint DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `contract_id` (`contract_id`),
  KEY `insurance_company_id` (`insurance_company_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='产品表';

CREATE TABLE IF NOT EXISTS `fa_product_commission` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `product_id` int unsigned NOT NULL DEFAULT '0' COMMENT '产品ID',
  `target_type` enum('sales','channel') NOT NULL DEFAULT 'sales' COMMENT '对象类型',
  `target_id` int unsigned NOT NULL DEFAULT '0' COMMENT '销售/渠道ID',
  `commission_rate` decimal(5,2) unsigned DEFAULT NULL COMMENT '佣金比例(%)，空则使用默认',
  `createtime` bigint DEFAULT NULL COMMENT '创建时间',
  `updatetime` bigint DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `product_target` (`product_id`,`target_type`,`target_id`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='产品佣金配置';

SET FOREIGN_KEY_CHECKS = 1;
