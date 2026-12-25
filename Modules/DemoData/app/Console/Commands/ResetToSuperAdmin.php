<?php

namespace Modules\DemoData\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Modules\DemoData\Services\SuperAdminOnlyReset;
use Symfony\Component\Process\Process;

class ResetToSuperAdmin extends Command
{
    protected $signature='buildself:reset-superadmin {--email= : New Super Admin email} {--execute : Delete all business records and other users} {--password-stdin : Read the password from standard input}';
    protected $description='Back up the database and uploads, then leave only one Super Admin account and required access definitions';

    public function handle(SuperAdminOnlyReset $reset): int
    {
        if(!$this->option('execute')){$this->error('Use --execute to authorize the reset.');return self::FAILURE;}
        if(!app()->isDownForMaintenance()){$this->error('Put the application in maintenance mode before resetting.');return self::FAILURE;}
        $email=(string)$this->option('email');
        $password=$this->option('password-stdin') ? rtrim(stream_get_contents(STDIN),"\r\n") : $this->secret('New Super Admin password');
        \Illuminate\Support\Facades\Validator::make(compact('email','password'),['email'=>'required|email|max:255','password'=>'required|string|min:12'])->validate();
        umask(0077);
        $backup=new Process([PHP_BINARY,base_path('deploy/backup-database.php')]);$backup->setTimeout(120);$backup->mustRun();
        $this->line(trim($backup->getOutput()));
        $backupDirectory='/var/www/real-estate/shared/backups';
        $disk=Storage::disk('local');$root=realpath($disk->path(''));$directories=[];
        foreach(['projects','construction'] as $directory) {
            $path=$disk->path($directory);
            if(!is_dir($path))continue;
            if(is_link($path) || !$root || !str_starts_with((string)realpath($path),$root.DIRECTORY_SEPARATOR))throw new \RuntimeException('Unexpected upload path. Reset stopped.');
            $directories[]=$directory;
        }
        if($directories) {
            $archive=$backupDirectory.'/'.gmdate('Ymd-His').'-uploads-'.bin2hex(random_bytes(4)).'.tar.gz';
            $process=new Process(['tar','-czf',$archive,'-C',$root,...$directories]);$process->setTimeout(120);$process->mustRun();chmod($archive,0600);
            $this->line('Project uploads backed up.');
        }
        $user=$reset->run($email,(string)$password);
        foreach($directories as $directory)if(!$disk->deleteDirectory($directory))throw new \RuntimeException('Database reset completed, but upload cleanup needs attention.');
        $this->info('Reset complete. Only the new Super Admin and required access definitions remain.');
        $this->line('Administrator: '.$user->email);
        return self::SUCCESS;
    }
}
