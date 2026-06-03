<?php

declare(strict_types=1);

namespace app\common\library;

use app\common\model\DateCode;
use think\Db;

/**
 * 日期编号服务
 */
class DateCodeService
{
    /**
     * 销售端可见天数（今天、昨天、前天）
     */
    const SALES_VISIBLE_DAYS = 3;

    /**
     * 生成唯一编号最大重试次数
     */
    const MAX_GENERATE_ATTEMPTS = 30;

    /**
     * 确保数据表存在
     */
    public static function ensureSchema()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        $table = Db::name('date_code')->getTable();
        $result = Db::query("SHOW TABLES LIKE '{$table}'");
        if (!empty($result)) {
            return;
        }

        Db::execute("CREATE TABLE IF NOT EXISTS `{$table}` (
          `id` int unsigned NOT NULL AUTO_INCREMENT COMMENT 'ID',
          `code` char(8) NOT NULL DEFAULT '' COMMENT '8位日期编号',
          `code_date` date NOT NULL COMMENT '所属日期',
          `createtime` bigint DEFAULT NULL COMMENT '创建时间',
          PRIMARY KEY (`id`),
          UNIQUE KEY `code` (`code`),
          UNIQUE KEY `code_date` (`code_date`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='日期编号'");
    }

    /**
     * 获取或生成指定日期的编号
     *
     * @param string $date Y-m-d
     */
    public static function ensureForDate($date)
    {
        self::ensureSchema();
        $date = self::normalizeDate($date);

        $existing = DateCode::where('code_date', $date)->find();
        if ($existing) {
            return $existing;
        }

        Db::startTrans();
        try {
            $existing = DateCode::where('code_date', $date)->lock(true)->find();
            if ($existing) {
                Db::commit();
                return $existing;
            }

            $record = DateCode::create([
                'code'       => self::generateUniqueCode(),
                'code_date'  => $date,
                'createtime' => time(),
            ]);
            Db::commit();
            return $record;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 生成今日编号（供定时任务调用）
     */
    public static function generateToday()
    {
        return self::ensureForDate(date('Y-m-d'));
    }

    /**
     * 销售端：最近3天日期编号
     */
    public static function getListForSales()
    {
        $list = [];
        for ($i = 0; $i < self::SALES_VISIBLE_DAYS; $i++) {
            $date = date('Y-m-d', strtotime('-' . $i . ' days'));
            $record = self::ensureForDate($date);
            $list[] = self::formatItem($record, $i);
        }
        return $list;
    }

    /**
     * 格式化列表项
     */
    public static function formatItem(DateCode $record, $dayOffset = null)
    {
        if ($dayOffset === null) {
            $today = date('Y-m-d');
            $recordDate = $record->code_date;
            if (is_numeric($recordDate)) {
                $recordDate = date('Y-m-d', (int)$recordDate);
            }
            $dayOffset = (int)round((strtotime($today) - strtotime((string)$recordDate)) / 86400);
        }

        return [
            'id'         => (int)$record->id,
            'date'       => (string)$record->code_date,
            'code'       => (string)$record->code,
            'date_label' => self::getDateLabel((int)$dayOffset),
            'createtime' => (int)$record->createtime,
        ];
    }

    /**
     * 日期相对标签
     */
    public static function getDateLabel($dayOffset)
    {
        switch ((int)$dayOffset) {
            case 0:
                return '今天';
            case 1:
                return '昨天';
            case 2:
                return '前天';
            default:
                return '';
        }
    }

    /**
     * 生成全局唯一的8位数字编号
     */
    protected static function generateUniqueCode()
    {
        for ($i = 0; $i < self::MAX_GENERATE_ATTEMPTS; $i++) {
            $code = str_pad((string)mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT);
            if (!DateCode::where('code', $code)->count()) {
                return $code;
            }
        }
        throw new \RuntimeException('无法生成唯一日期编号，请稍后重试');
    }

    /**
     * 规范化日期
     */
    protected static function normalizeDate($date)
    {
        $timestamp = strtotime((string)$date);
        if ($timestamp === false) {
            throw new \InvalidArgumentException('日期格式无效');
        }
        return date('Y-m-d', $timestamp);
    }
}
