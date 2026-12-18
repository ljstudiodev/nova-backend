<?php

namespace App\Console\Commands;

use App\Actions\Contracts\ExpireCertificatesActionInterface;
use Illuminate\Console\Command;
use Symfony\Component\Console\Command\Command as CommandAlias;

class CertificateExpireConsole extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'certificate:expire';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Expiring outdated certificates';

    /**
     * Execute the console command.
     */
    public function handle(ExpireCertificatesActionInterface $action)
    {
        $failed = $action->execute();
        if ($failed > 0) {
            $this->error("$failed certifies failed on expire");
            return CommandAlias::FAILURE;
        }
        $this->info('Expired certificates');
        return CommandAlias::SUCCESS;
    }
}
