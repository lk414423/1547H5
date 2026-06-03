<?php

declare(strict_types=1);

namespace app\common\library;

use app\admin\model\InsuranceCompany;
use app\common\model\ChannelCommissionLog;
use app\common\model\SalesCommissionLog;

/**
 * 佣金与费用管理列表
 */
class OrderCommissionFeeService
{
    /**
     * @param \think\Collection|array<int, mixed> $list
     */
    public static function enrichList($list)
    {
        $orderIds = [];
        $insuranceIds = [];
        foreach ($list as $item) {
            $orderIds[] = (int)$item->id;
            $companyId = (int)($item->insurance_company_id ?? 0);
            if ($companyId <= 0 && $item->product) {
                $companyId = (int)($item->product->insurance_company_id ?? 0);
            }
            if ($companyId > 0) {
                $insuranceIds[] = $companyId;
            }
        }

        $salesEarnMap = [];
        $channelEarnMap = [];
        if ($orderIds) {
            $salesEarnMap = SalesCommissionLog::where('order_id', 'in', $orderIds)
                ->where('type', 'earn')
                ->column('money', 'order_id');
            $channelEarnMap = ChannelCommissionLog::where('order_id', 'in', $orderIds)
                ->where('type', 'earn')
                ->column('money', 'order_id');
        }

        $insuranceNameMap = [];
        if ($insuranceIds) {
            $insuranceNameMap = InsuranceCompany::where('id', 'in', array_unique($insuranceIds))
                ->column('name', 'id');
        }

        foreach ($list as $item) {
            self::formatRow($item, $salesEarnMap, $channelEarnMap, $insuranceNameMap);
        }
    }

    /**
     * @param array<int, mixed> $salesEarnMap
     * @param array<int, mixed> $channelEarnMap
     * @param array<int, string> $insuranceNameMap
     */
    public static function formatRow($item, array $salesEarnMap = [], array $channelEarnMap = [], array $insuranceNameMap = [])
    {
        $orderId = (int)$item->id;
        $product = $item->product;
        $sales = $item->sales;
        $channel = $item->channel;

        $insuranceCompanyId = (int)($item->insurance_company_id ?? 0);
        if ($insuranceCompanyId <= 0 && $product) {
            $insuranceCompanyId = (int)($item->product->insurance_company_id ?? 0);
        }

        $productName = $product ? (string)$product->name : '-';
        $insuranceRate = $product ? (string)($product->insurance_commission_rate ?? '0.00') : '0.00';
        $insuranceCompanyName = $insuranceNameMap[$insuranceCompanyId]
            ?? ($product && $product->insuranceCompany ? (string)$product->insuranceCompany->name : '-');

        $salesRate = ProductService::getCommissionRate(
            (int)$item->product_id,
            'sales',
            (int)$item->sales_id
        );
        $channelRate = (int)$item->channel_id > 0
            ? ProductService::getCommissionRate((int)$item->product_id, 'channel', (int)$item->channel_id)
            : '0.00';

        $salesActual = isset($salesEarnMap[$orderId])
            ? round((float)$salesEarnMap[$orderId], 2)
            : round((float)($item->commission ?? 0), 2);
        $channelActual = isset($channelEarnMap[$orderId])
            ? round((float)$channelEarnMap[$orderId], 2)
            : 0.0;

        $item->product_name = $productName;
        $item->insurance_commission_rate = self::formatRate($insuranceRate);
        $item->insurance_company_name = $insuranceCompanyName ?: '-';
        $item->product_insurance_text = $productName . ' / ' . self::formatRate($insuranceRate) . ' / ' . ($insuranceCompanyName ?: '-');

        $item->sales_username = $sales ? (string)$sales->username : '-';
        $item->sales_name = $sales ? (string)$sales->name : '-';
        $item->sales_commission_rate = self::formatRate($salesRate);
        $item->sales_commission_amount = $salesActual;
        $item->sales_commission_text = self::buildPersonCommissionText(
            $item->sales_username,
            $item->sales_name,
            $item->sales_commission_rate,
            $salesActual
        );

        if ((int)$item->channel_id > 0 && $channel) {
            $item->channel_username = (string)$channel->username;
            $item->channel_name = (string)$channel->name;
            $item->channel_commission_rate = self::formatRate($channelRate);
            $item->channel_commission_amount = $channelActual;
            $item->channel_commission_text = self::buildPersonCommissionText(
                $item->channel_username,
                $item->channel_name,
                $item->channel_commission_rate,
                $channelActual
            );
        } else {
            $item->channel_username = '-';
            $item->channel_name = '-';
            $item->channel_commission_rate = '-';
            $item->channel_commission_amount = 0.0;
            $item->channel_commission_text = '-';
        }

        $item->service_fee = round((float)($item->service_fee ?? $item->amount ?? 0), 2);
        $item->approve_time_text = self::formatTime($item->approve_time ?? null);
    }

    protected static function buildPersonCommissionText($username, $name, $rate, $amount)
    {
        return sprintf(
            '%s / %s / %s / ¥%s',
            $username ?: '-',
            $name ?: '-',
            $rate,
            number_format((float)$amount, 2, '.', '')
        );
    }

    protected static function formatRate($rate)
    {
        $value = round((float)$rate, 2);
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') . '%';
    }

    protected static function formatTime($timestamp)
    {
        $timestamp = (int)$timestamp;
        return $timestamp > 0 ? date('Y-m-d H:i:s', $timestamp) : '-';
    }
}
