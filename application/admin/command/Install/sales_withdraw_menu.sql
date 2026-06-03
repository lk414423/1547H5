-- 销售提现记录后台菜单（父级：sales，pid 请按实际 fa_auth_rule 中 sales 菜单 ID 调整，默认 120）
SET NAMES utf8mb4;

INSERT INTO `fa_auth_rule` (`type`, `pid`, `name`, `title`, `icon`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`)
SELECT 'file', (SELECT `id` FROM `fa_auth_rule` WHERE `name` = 'sales' LIMIT 1), 'sales/withdraw', '提现记录', 'fa fa-credit-card', '', '销售提现申请审核', 1, NULL, '', 'txjl', 'tixianjilu', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 'normal'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `fa_auth_rule` WHERE `name` = 'sales/withdraw');

INSERT INTO `fa_auth_rule` (`type`, `pid`, `name`, `title`, `icon`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`)
SELECT 'file', (SELECT `id` FROM `fa_auth_rule` WHERE `name` = 'sales/withdraw' LIMIT 1), 'sales/withdraw/index', '查看', 'fa fa-circle-o', '', '', 0, NULL, '', '', '', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 'normal'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `fa_auth_rule` WHERE `name` = 'sales/withdraw/index');

INSERT INTO `fa_auth_rule` (`type`, `pid`, `name`, `title`, `icon`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`)
SELECT 'file', (SELECT `id` FROM `fa_auth_rule` WHERE `name` = 'sales/withdraw' LIMIT 1), 'sales/withdraw/detail', '详情', 'fa fa-circle-o', '', '', 0, NULL, '', '', '', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 'normal'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `fa_auth_rule` WHERE `name` = 'sales/withdraw/detail');

INSERT INTO `fa_auth_rule` (`type`, `pid`, `name`, `title`, `icon`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`)
SELECT 'file', (SELECT `id` FROM `fa_auth_rule` WHERE `name` = 'sales/withdraw' LIMIT 1), 'sales/withdraw/approve', '审核通过', 'fa fa-circle-o', '', '', 0, NULL, '', '', '', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 'normal'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `fa_auth_rule` WHERE `name` = 'sales/withdraw/approve');

INSERT INTO `fa_auth_rule` (`type`, `pid`, `name`, `title`, `icon`, `condition`, `remark`, `ismenu`, `menutype`, `extend`, `py`, `pinyin`, `createtime`, `updatetime`, `weigh`, `status`)
SELECT 'file', (SELECT `id` FROM `fa_auth_rule` WHERE `name` = 'sales/withdraw' LIMIT 1), 'sales/withdraw/reject', '审核拒绝', 'fa fa-circle-o', '', '', 0, NULL, '', '', '', UNIX_TIMESTAMP(), UNIX_TIMESTAMP(), 0, 'normal'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `fa_auth_rule` WHERE `name` = 'sales/withdraw/reject');

-- 注意：请勿将 Admin 组 rules 从 * 改为仅本菜单 ID，否则会丢失全部后台权限
-- Admin 组默认 rules='*' 已包含本菜单；其他角色请在「权限管理 → 角色组」中手动勾选
