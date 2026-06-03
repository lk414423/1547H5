-- 日期编号模块
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `fa_date_code` (
  `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
  `code` char(8) NOT NULL DEFAULT '' COMMENT '8位日期编号',
  `code_date` date NOT NULL COMMENT '所属日期',
  `createtime` bigint DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  UNIQUE KEY `code_date` (`code_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='日期编号';

SET FOREIGN_KEY_CHECKS = 1;
