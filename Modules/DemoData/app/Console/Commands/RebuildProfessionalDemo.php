<?php

namespace Modules\DemoData\Console\Commands;

use Modules\DemoData\Database\Seeders\ProfessionalDemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class RebuildProfessionalDemo extends Command
{
    protected $signature = 'buildself:rebuild-demo {--execute : Replace all non-project data with demonstration records}';
    protected $description = 'Back up and rebuild demo accounts, roles, inventory and transactions while preserving projects and project images';

    public function handle(ProfessionalDemoSeeder $reset): int
    {
        if (!$this->option('execute')) { $this->error('Use --execute to replace all non-project data.'); return self::FAILURE; }
        if (!app()->isDownForMaintenance()) { $this->error('Put the application in maintenance mode before rebuilding demo data.'); return self::FAILURE; }
        $backup=new Process([PHP_BINARY,base_path('deploy/backup-database.php')]); $backup->setTimeout(120); $backup->mustRun();
        $this->line(trim($backup->getOutput()));
        $password=Str::password(22);
        $summary=$reset->run($password);
        $this->table(['Item','Count'],collect($summary)->map(fn($value,$key)=>[$key,$value])->values()->all());
        $this->line('New administrator email: superadmin@gmail.com');
        $this->line('New administrator password: '.$password);
        $this->info('All seeded people, rates and transactions are demonstration data. Staff passwords can be set from User Accounts. Member accounts are invited, not enabled.');
        return self::SUCCESS;
    }
}
