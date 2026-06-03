-- 事故理赔表结构
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `fa_claim` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `claim_sn` varchar(32) NOT NULL DEFAULT '' COMMENT '售后订单编号',
  `order_id` int unsigned NOT NULL DEFAULT '0' COMMENT '售前订单ID',
  `order_sn` varchar(32) NOT NULL DEFAULT '' COMMENT '售前订单编号',
  `sales_id` int unsigned NOT NULL DEFAULT '0' COMMENT '销售ID',
  `channel_id` int unsigned NOT NULL DEFAULT '0' COMMENT '渠道ID',
  `franchisee_id` int unsigned NOT NULL DEFAULT '0' COMMENT '加盟商ID',
  `order_snapshot` mediumtext COMMENT '订单快照JSON',
  `remark` varchar(500) NOT NULL DEFAULT '' COMMENT '备注',
  `status` enum('pending','following','completed','closed') NOT NULL DEFAULT 'pending' COMMENT '状态',
  `creator_admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '创建人',
  `createtime` bigint DEFAULT NULL COMMENT '创建时间',
  `updatetime` bigint DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `claim_sn` (`claim_sn`),
  KEY `order_id` (`order_id`),
  KEY `order_sn` (`order_sn`),
  KEY `franchisee_id` (`franchisee_id`),
  KEY `creator_admin_id` (`creator_admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='事故理赔/售后单';

CREATE TABLE IF NOT EXISTS `fa_claim_follower` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `claim_id` int unsigned NOT NULL DEFAULT '0' COMMENT '售后单ID',
  `admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '跟进人员ID',
  `createtime` bigint DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `claim_admin` (`claim_id`,`admin_id`),
  KEY `admin_id` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='理赔跟进人员';

CREATE TABLE IF NOT EXISTS `fa_claim_task` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `claim_id` int unsigned NOT NULL DEFAULT '0' COMMENT '售后单ID',
  `task_type` varchar(32) NOT NULL DEFAULT '' COMMENT '任务类型',
  `title` varchar(200) NOT NULL DEFAULT '' COMMENT '摘要标题',
  `content` text COMMENT '摘要说明',
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '摘要金额',
  `payload` mediumtext COMMENT '任务JSON',
  `status` enum('pending_biz','biz_rejected','pending_finance','finance_rejected','approved') NOT NULL DEFAULT 'pending_biz' COMMENT '审核状态',
  `confirm_terminate_contract` tinyint DEFAULT NULL COMMENT '是否确认终止合同0否1是',
  `biz_audit_admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '业务审核人',
  `biz_audit_time` bigint DEFAULT NULL COMMENT '业务审核时间',
  `biz_audit_remark` varchar(500) NOT NULL DEFAULT '' COMMENT '业务审核备注',
  `finance_audit_admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '财务审核人',
  `finance_audit_time` bigint DEFAULT NULL COMMENT '财务审核时间',
  `finance_audit_remark` varchar(500) NOT NULL DEFAULT '' COMMENT '财务审核备注',
  `submit_admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '提交人',
  `createtime` bigint DEFAULT NULL COMMENT '创建时间',
  `updatetime` bigint DEFAULT NULL COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `claim_id` (`claim_id`),
  KEY `task_type` (`task_type`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='售后跟进任务';

CREATE TABLE IF NOT EXISTS `fa_claim_remark` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `claim_id` int unsigned NOT NULL DEFAULT '0' COMMENT '售后单ID',
  `admin_id` int unsigned NOT NULL DEFAULT '0' COMMENT '操作人ID',
  `admin_name` varchar(50) NOT NULL DEFAULT '' COMMENT '操作人',
  `content` varchar(500) NOT NULL DEFAULT '' COMMENT '备注内容',
  `createtime` bigint DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `claim_id` (`claim_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='售后单备注';

SET FOREIGN_KEY_CHECKS = 1;
