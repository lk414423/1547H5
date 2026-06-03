<?php

declare(strict_types=1);

namespace app\common\library;

use app\common\model\SalesBankCard;
use app\common\model\SalesWithdraw;
use think\Db;

/**
 * 销售银行卡业务
 */
class SalesBankCardService
{
    /**
     * 获取归属银行卡
     */
    public static function getOwnedCard($cardId, $salesId)
    {
        $card = SalesBankCard::where('id', (int)$cardId)
            ->where('sales_id', (int)$salesId)
            ->find();
        if (!$card) {
            throw new \Exception('银行卡不存在');
        }
        return $card;
    }

    /**
     * 默认银行卡
     */
    public static function getDefaultCard($salesId)
    {
        return SalesBankCard::where('sales_id', (int)$salesId)
            ->where('is_default', 1)
            ->order('id desc')
            ->find();
    }

    /**
     * 列表项格式化
     */
    public static function formatCardItem(SalesBankCard $card)
    {
        $bankName = (string)$card->bank_name;
        $branchName = (string)$card->branch_name;

        return [
            'id'              => (int)$card->id,
            'real_name'       => (string)$card->real_name,
            'bank_name'       => $bankName,
            'branch_name'     => $branchName,
            'bank_display'    => $bankName . $branchName,
            'card_no'         => (string)$card->card_no,
            'is_default'      => (int)$card->is_default,
            'is_default_text' => (int)$card->is_default === 1 ? '默认' : '',
            'createtime'      => (int)$card->createtime,
            'updatetime'      => (int)$card->updatetime,
        ];
    }

    /**
     * 保存银行卡
     */
    public static function saveCard($salesId, array $data, $cardId = 0)
    {
        $payload = self::validatePayload($data);
        $salesId = (int)$salesId;
        $isDefault = (int)($payload['is_default'] ?? 0) === 1 ? 1 : 0;

        Db::startTrans();
        try {
            if ($cardId > 0) {
                $card = self::getOwnedCard($cardId, $salesId);
                $otherCount = SalesBankCard::where('sales_id', $salesId)
                    ->where('id', '<>', (int)$card->id)
                    ->count();
                if ($isDefault === 0 && $otherCount === 0) {
                    $isDefault = 1;
                    $payload['is_default'] = 1;
                }
                $card->save($payload);
            } else {
                $count = SalesBankCard::where('sales_id', $salesId)->count();
                if ($count === 0) {
                    $isDefault = 1;
                }
                $payload['sales_id'] = $salesId;
                $payload['is_default'] = $isDefault;
                $card = SalesBankCard::create($payload);
            }

            if ($isDefault === 1) {
                self::setDefaultExclusive($salesId, (int)$card->id);
            }

            Db::commit();
            return $card;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 删除银行卡
     */
    public static function deleteCard($cardId, $salesId)
    {
        $card = self::getOwnedCard($cardId, $salesId);

        $pending = SalesWithdraw::where('sales_id', (int)$salesId)
            ->where('bank_card_id', (int)$card->id)
            ->where('status', 'pending')
            ->count();
        if ($pending > 0) {
            throw new \Exception('该银行卡有待审核提现，无法删除');
        }

        Db::startTrans();
        try {
            $wasDefault = (int)$card->is_default === 1;
            $card->delete();

            if ($wasDefault) {
                $next = SalesBankCard::where('sales_id', (int)$salesId)
                    ->order('id desc')
                    ->find();
                if ($next) {
                    self::setDefaultExclusive((int)$salesId, (int)$next->id);
                }
            }

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 提现用银行卡快照
     */
    public static function resolveWithdrawCard($salesId, $bankCardId = 0)
    {
        if ($bankCardId > 0) {
            $card = self::getOwnedCard($bankCardId, $salesId);
        } else {
            $card = self::getDefaultCard($salesId);
            if (!$card) {
                throw new \Exception('请先添加银行卡');
            }
        }

        return [
            'bank_card_id' => (int)$card->id,
            'real_name'    => (string)$card->real_name,
            'bank_name'    => (string)$card->bank_name,
            'branch_name'  => (string)$card->branch_name,
            'card_no'      => (string)$card->card_no,
        ];
    }

    protected static function validatePayload(array $data)
    {
        $realName = trim((string)($data['real_name'] ?? ''));
        $bankName = trim((string)($data['bank_name'] ?? ''));
        $branchName = trim((string)($data['branch_name'] ?? ''));
        $cardNo = preg_replace('/\s+/', '', (string)($data['card_no'] ?? ''));
        $isDefault = (int)($data['is_default'] ?? 0);

        if ($realName === '') {
            throw new \Exception('请输入姓名');
        }
        if ($bankName === '') {
            throw new \Exception('请输入开户行');
        }
        if ($branchName === '') {
            throw new \Exception('请输入开户支行名称');
        }
        if ($cardNo === '' || !preg_match('/^\d{10,30}$/', $cardNo)) {
            throw new \Exception('请输入正确的银行卡号');
        }

        return [
            'real_name'   => $realName,
            'bank_name'   => $bankName,
            'branch_name' => $branchName,
            'card_no'     => $cardNo,
            'is_default'  => $isDefault === 1 ? 1 : 0,
        ];
    }

    protected static function setDefaultExclusive($salesId, $cardId)
    {
        SalesBankCard::where('sales_id', (int)$salesId)
            ->where('id', '<>', (int)$cardId)
            ->update(['is_default' => 0]);
        SalesBankCard::where('id', (int)$cardId)->update(['is_default' => 1]);
    }
}
