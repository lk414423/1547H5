<?php

declare(strict_types=1);

namespace app\common\library;

/**
 * 提现配置与手续费计算（销售/渠道共用）
 */
class WithdrawConfigService
{
    /**
     * 提现配置
     */
    public static function getConfig()
    {
        $feeRate = self::getFeeRate();
        return [
            'fee_rate'         => $feeRate,
            'fee_rate_text'    => rtrim(rtrim(number_format($feeRate, 2, '.', ''), '0'), '.') . '%',
            'min_amount'       => self::getMinAmount(),
            'instructions'     => self::getInstructions(),
            'instructions_raw' => strip_tags(self::getInstructions()),
        ];
    }

    /**
     * 计算提现手续费
     *
     * @return array{amount:float,fee_rate:float,fee:float,actual_amount:float}
     */
    public static function calculate($amount)
    {
        $amount = round((float)$amount, 2);
        if ($amount <= 0) {
            throw new \Exception('提现金额必须大于0');
        }

        $minAmount = self::getMinAmount();
        if ($minAmount > 0 && $amount < $minAmount) {
            throw new \Exception('提现金额不能低于' . number_format($minAmount, 2, '.', '') . '元');
        }

        $feeRate = self::getFeeRate();
        $fee = round($amount * $feeRate / 100, 2);
        $actualAmount = round($amount - $fee, 2);
        if ($actualAmount <= 0) {
            throw new \Exception('提现金额扣除手续费后须大于0');
        }

        return [
            'amount'         => $amount,
            'fee_rate'       => $feeRate,
            'fee'            => $fee,
            'actual_amount'  => $actualAmount,
            'fee_rate_text'  => rtrim(rtrim(number_format($feeRate, 2, '.', ''), '0'), '.') . '%',
        ];
    }

    public static function getFeeRate()
    {
        $rate = (float)config('site.withdrawal_fee');
        if ($rate < 0) {
            $rate = 0;
        }
        if ($rate > 100) {
            $rate = 100;
        }
        return $rate;
    }

    public static function getMinAmount()
    {
        $min = config('site.withdrawal_min_amount');
        if ($min === null || $min === '') {
            return 0.0;
        }
        return max(0, round((float)$min, 2));
    }

    public static function getInstructions()
    {
        return (string)config('site.withdrawal_instructions');
    }
}
