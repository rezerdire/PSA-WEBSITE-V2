<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ImportNonmemberMasterList extends Command
{
    protected $signature = 'masterlist:import-nonmembers {csv=public/masterlist/nonmember.csv : Nonmember CSV path}';

    protected $description = 'Replace nonmember entries in the evaluation master list from a CSV file';

    public function handle(): int
    {
        return $this->call('masterlist:import', [
            'nonmembers' => $this->argument('csv'),
            '--nonmembers-only' => true,
        ]);
    }
}
