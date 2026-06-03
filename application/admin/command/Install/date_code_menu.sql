-- 日期编号后台菜单（执行前请确认 fa_auth_rule 中无重复 name）
-- 可将 pid 改为合适的父级菜单 ID（如销售管理菜单 ID）

SET NAMES utf8mb4;

INSERT INTO `fa_auth_rule` (`type`, `pid`, `name`, `title`, `icon`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`)
SELECT 'file', 0, 'date', '日期编号', 'fa fa-calendar-check-o', '', '每日8位随机编号', 1, NULL, '', 'rqbh', 'riqibianhao', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 80, 'normal'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `fa_auth_rule` WHERE `name` = 'date');

INSERT INTO `fa_auth_rule` (`type`, `pid`, `name`, `title`, `icon`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`)
SELECT 'file', (SELECT `id` FROM `fa_auth_rule` WHERE `name` = 'date' LIMIT 1), 'date/code', '编号列表', 'fa fa-circle-o', '', '', 1, NULL, '', 'bhlb', 'bianhaoliebiao', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 'normal'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `fa_auth_rule` WHERE `name` = 'date/code');

INSERT INTO `fa_auth_rule` (`type`, `pid`, `name`, `title`, `icon`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`)
SELECT 'file', (SELECT `id` FROM `fa_auth_rule` WHERE `name` = 'date/code' LIMIT 1), 'date/code/index', '查看', 'fa fa-circle-o', '', '', 0, NULL, '', '', '', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 'normal'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `fa_auth_rule` WHERE `name` = 'date/code/index');
