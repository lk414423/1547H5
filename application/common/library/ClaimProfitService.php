<?php

declare(strict_types=1);

namespace app\common\library;

use app\common\model\Claim;
use app\common\model\ClaimTask;
use app\common\model\Order;

/**
 * 售后单盈利分析
 */
class ClaimProfitService
{
    /**
     * 计算单笔售后业务盈利
     *
     * @return array<string, mixed>
     */
    public static function analyze($claimId)
    {
        ClaimSchemaService::ensureSchema();
        $claim = Claim::get((int)$claimId);
        if (!$claim) {
            throw new \Exception('售后单不存在');
        }

        $snapshot = ClaimService::decodeSnapshot($claim->order_snapshot);
        $serviceFee = self::resolveServiceFee($claim, $snapshot);

        $repair = self::getLatestTaskPayload((int)$claimId, 'repair_node');
        $salvage = self::getLatestTaskPayload((int)$claimId, 'salvage_disposal');
        $expense = self::getLatestTaskPayload((int)$claimId, 'company_expense');
        $compensation = self::getLatestTaskPayload((int)$claimId, 'company_compensation');

        $repairRebate = self::resolveTaskAmount($repair, 'intermediary_fee');
        $salvageAmount = self::resolveTaskAmount($salvage, 'amount');
        $compensationAmount = self::resolveTaskAmount($compensation, 'compensation_amount');
        $insuranceRebate = self::resolveInsuranceRebate($expense);

        $expenseItems = self::resolveExpenseItems($expense);
        $expenseTotal = $expenseItems['total'];

        $incomeTotal = round(
            $repairRebate + $salvageAmount + $compensationAmount + $serviceFee + $insuranceRebate,
            2
        );
        $profit = round($incomeTotal - $expenseTotal, 2);
        $formulaFull = self::buildFormulaFullText($expense);
        $calculationSteps = self::buildCalculationSteps(
            $repairRebate,
            $salvageAmount,
            $compensationAmount,
            $serviceFee,
            $insuranceRebate,
            $expenseItems
        );

        return [
            'claim_id'     => (int)$claim->id,
            'claim_sn'     => (string)$claim->claim_sn,
            'order_sn'     => (string)$claim->order_sn,
            'income'       => [
                'repair_rebate'        => self::formatMoneyItem('维修返点金额', $repairRebate, $repair),
                'salvage_amount'       => self::formatMoneyItem('残值拍卖金额', $salvageAmount, $salvage),
                'compensation_amount'  => self::formatMoneyItem('主体公司赔付', $compensationAmount, $compensation),
                'service_fee'          => self::formatMoneyItem('产品合同服务金额', $serviceFee, null, 'order'),
                'insurance_rebate'     => self::formatMoneyItem('保险返点', $insuranceRebate, $expense),
                'total'                => $incomeTotal,
            ],
            'expense'      => $expenseItems,
            'profit'       => $profit,
            'formula_text' => $formulaFull,
            'formula_full' => $formulaFull,
            'calculation_steps' => $calculationSteps,
            'task_sources' => [
                'repair_node'          => self::taskSourceMeta($repair),
                'salvage_disposal'     => self::taskSourceMeta($salvage),
                'company_expense'      => self::taskSourceMeta($expense),
                'company_compensation' => self::taskSourceMeta($compensation),
            ],
        ];
    }

    protected static function resolveServiceFee(Claim $claim, array $snapshot)
    {
        $fee = self::amount($snapshot['service_fee'] ?? null);
        if ($fee > 0) {
            return $fee;
        }
        if ((int)$claim->order_id > 0) {
            $order = Order::get((int)$claim->order_id);
            if ($order) {
                return self::amount($order->service_fee);
            }
        }
        return 0.0;
    }

    protected static function resolveInsuranceRebate(array $payload)
    {
        if (!self::isCountedInProfit($payload)) {
            return 0.0;
        }
        if (($payload['expense_type'] ?? '') !== 'new_car') {
            return 0.0;
        }
        if ((string)($payload['has_intermediary_fee'] ?? '') !== '1') {
            return 0.0;
        }
        return self::amount($payload['intermediary_fee_amount'] ?? null);
    }

    protected static function resolveTaskAmount(array $payload, $field)
    {
        if (!self::isCountedInProfit($payload)) {
            return 0.0;
        }
        return self::amount($payload[$field] ?? null);
    }

    protected static function isCountedInProfit(array $payload)
    {
        return ($payload['_counted_in_profit'] ?? true) !== false;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function resolveExpenseItems(array $payload)
    {
        $items = [];
        $total = 0.0;

        if (!self::isCountedInProfit($payload)) {
            return [
                'mode'      => '',
                'mode_text' => '待业务审核',
                'items'     => [],
                'total'     => 0.0,
            ];
        }

        if (($payload['expense_type'] ?? '') === 'new_car') {
            $purchase = self::amount($payload['purchase_amount'] ?? null);
            $tax = self::amount($payload['purchase_tax'] ?? null);
            $license = self::amount($payload['license_fee'] ?? null);
            $items[] = self::formatMoneyItem('新车金额', $purchase, $payload);
            $items[] = self::formatMoneyItem('购置税', $tax, $payload);
            $items[] = self::formatMoneyItem('上牌服务费', $license, $payload);
            $total = round($purchase + $tax + $license, 2);
            $mode = 'new_car';
            $modeText = '换新车';
        } elseif (($payload['expense_type'] ?? '') === 'no_new_car') {
            $transfer = self::amount($payload['transfer_amount'] ?? null);
            $items[] = self::formatMoneyItem('赔付客户金额', $transfer, $payload);
            $total = $transfer;
            $mode = 'no_new_car';
            $modeText = '不换新车';
        } else {
            $mode = '';
            $modeText = '未提交';
        }

        return [
            'mode'      => $mode,
            'mode_text' => $modeText,
            'items'     => $items,
            'total'     => $total,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function getLatestTaskPayload($claimId, $taskType)
    {
        $statusPriority = [
            'approved'        => true,
            'pending_finance' => true,
            'pending_biz'     => false,
        ];

        foreach ($statusPriority as $status => $countedInProfit) {
            $payload = self::fetchTaskPayload((int)$claimId, (string)$taskType, (string)$status);
            if (!empty($payload['_task_id'])) {
                $payload['_counted_in_profit'] = $countedInProfit;
                return $payload;
            }
        }

        return [
            '_task_id'            => 0,
            '_task_status'        => '',
            '_task_status_text'   => '',
            '_counted_in_profit'  => false,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected static function fetchTaskPayload($claimId, $taskType, $status)
    {
        $task = ClaimTask::where('claim_id', (int)$claimId)
            ->where('task_type', (string)$taskType)
            ->where('status', (string)$status)
            ->order('id desc')
            ->find();

        if (!$task || empty($task->payload)) {
            return [
                '_task_id'     => 0,
                '_task_status' => '',
                '_task_status_text' => '',
            ];
        }

        $payload = json_decode((string)$task->payload, true);
        if (!is_array($payload)) {
            $payload = [];
        }
        $payload['_task_id'] = (int)$task->id;
        $payload['_task_status'] = (string)$task->status;
        $payload['_task_status_text'] = (string)$task->status_text;
        return $payload;
    }

    protected static function taskSourceMeta(array $payload)
    {
        $taskId = (int)($payload['_task_id'] ?? 0);
        if ($taskId <= 0) {
            return ['has_data' => false, 'status_text' => '未提交'];
        }
        return [
            'has_data'    => true,
            'task_id'     => $taskId,
            'status'      => (string)($payload['_task_status'] ?? ''),
            'status_text' => (string)($payload['_task_status_text'] ?? ''),
        ];
    }

    protected static function formatMoneyItem($label, $amount, $payload = null, $source = 'task')
    {
        $meta = ['label' => $label, 'amount' => $amount, 'amount_text' => self::moneyText($amount)];
        if ($source === 'order') {
            $meta['source'] = '售前订单';
            $meta['status_text'] = '订单快照/合同';
            return $meta;
        }
        $taskId = (int)($payload['_task_id'] ?? 0);
        $meta['source'] = $taskId > 0 ? '跟进任务#' . $taskId : '-';
        $statusText = (string)($payload['_task_status_text'] ?? '未提交');
        if ($taskId > 0 && !self::isCountedInProfit($payload)) {
            $statusText .= '（不计入盈利）';
        }
        $meta['status_text'] = $statusText;
        return $meta;
    }

    protected static function buildFormulaFullText(array $expense)
    {
        $income = '维修返点金额 + 残值拍卖金额 + 主体公司赔付 + 产品合同服务金额 + 保险返点';
        if (($expense['expense_type'] ?? '') === 'new_car') {
            return '公司盈利 = ' . $income . ' - 新车金额 - 购置税 - 上牌服务费';
        }
        if (($expense['expense_type'] ?? '') === 'no_new_car') {
            return '公司盈利 = ' . $income . ' - 赔付客户金额（不换新车）';
        }
        return '公司盈利 = ' . $income . ' - 新车金额 - 购置税 - 上牌服务费（换新车）或 - 赔付客户金额（不换新车）';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected static function buildCalculationSteps(
        $repairRebate,
        $salvageAmount,
        $compensationAmount,
        $serviceFee,
        $insuranceRebate,
        array $expenseItems
    ) {
        $steps = [
            self::calcStep('维修返点金额', $repairRebate, '+'),
            self::calcStep('残值拍卖金额', $salvageAmount, '+'),
            self::calcStep('主体公司赔付', $compensationAmount, '+'),
            self::calcStep('产品合同服务金额', $serviceFee, '+'),
            self::calcStep('保险返点', $insuranceRebate, '+'),
        ];

        foreach ($expenseItems['items'] as $item) {
            $steps[] = self::calcStep((string)$item['label'], (float)$item['amount'], '-');
        }

        return $steps;
    }

    protected static function calcStep($label, $amount, $sign)
    {
        return [
            'label'       => (string)$label,
            'amount'      => round((float)$amount, 2),
            'amount_text' => self::moneyText($amount),
            'sign'        => (string)$sign,
        ];
    }

    protected static function buildFormulaText(array $expense)
    {
        return self::buildFormulaFullText($expense);
    }

    protected static function amount($value)
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        return round((float)$value, 2);
    }

    protected static function moneyText($amount)
    {
        return '¥' . number_format((float)$amount, 2, '.', '');
    }
}
