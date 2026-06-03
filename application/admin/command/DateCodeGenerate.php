<?php

declare(strict_types=1);

namespace app\admin\command;

use app\common\library\DateCodeService;
use think\console\Command;
use think\console\Input;
use think\console\Output;

/**
 * 生成当日日期编号
 */
class DateCodeGenerate extends Command
{
    protected function configure()
    {
        $this->setName('datecode:generate')
            ->setDescription('Generate daily date code (8-digit unique number)');
    }

    protected function execute(Input $input, Output $output)
    {
        try {
            $record = DateCodeService::generateToday();
            $output->writeln("<info>Date code generated: {$record->code_date} => {$record->code}</info>");
        } catch (\Exception $e) {
            $output->writeln("<error>Failed: {$e->getMessage()}</error>");
            return 1;
        }
        return 0;
    }
}
