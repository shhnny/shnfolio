<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:set-portfolio-owner-password')]
#[Description('Command description')]
class SetPortfolioOwnerPassword extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        //
    }
}
