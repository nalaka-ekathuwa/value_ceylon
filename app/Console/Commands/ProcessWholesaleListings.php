<?php

namespace App\Console\Commands;

use App\Models\WholesalePayment;
use Illuminate\Console\Command;

class ProcessWholesaleListings extends Command
{
    protected $signature   = 'wholesale:process';
    protected $description = 'Mark wholesale listing periods that have ended as expired.';

    public function handle()
    {
        $expired = WholesalePayment::where('status', 'active')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);

        $this->info("Expired: {$expired} wholesale payments.");
    }
}
