<?php

namespace App\Console\Commands;

use App\Services\PermitWorkflowService;
use Illuminate\Console\Command;

class ExpirePermits extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'permits:expire';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Tandai izin yang tanggalnya sudah lewat sebagai kedaluwarsa';

    /**
     * Execute the console command.
     */
    public function handle(PermitWorkflowService $workflow): int
    {
        $count = $workflow->expireOverdue();

        $this->info("Berhasil menandai {$count} izin sebagai kedaluwarsa.");

        return self::SUCCESS;
    }
}
