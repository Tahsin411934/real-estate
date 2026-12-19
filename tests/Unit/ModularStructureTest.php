<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ModularStructureTest extends TestCase
{
    public function test_business_modules_keep_their_own_code_and_shared_resources_stay_generic(): void
    {
        $root = dirname(__DIR__, 2);
        foreach (['AccessControl','Projects','Members','Sales','Finance','Ownership','Dashboard','Website','DemoData','Materials','Construction'] as $name) {
            $this->assertFileExists($root.'/Modules/'.$name.'/module.json');
            $this->assertFileExists($root.'/Modules/'.$name.'/composer.json');
            $this->assertFileExists($root.'/Modules/'.$name.'/app/Providers/'.$name.'ServiceProvider.php');
            $this->assertFileExists($root.'/Modules/'.$name.'/routes/web.php');
        }
        foreach (['app/Support','resources/views/admin','resources/views/auth','resources/views/members'] as $path) {
            if (!is_dir($root.'/'.$path)) continue;
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root.'/'.$path, \FilesystemIterator::SKIP_DOTS));
            $count = 0;
            foreach ($files as $file) if ($file->isFile()) $count++;
            $this->assertSame(0, $count, 'Business files must stay in their module: '.$path);
        }
        $this->assertFileExists($root.'/resources/views/components/admin/data-table.blade.php');
        $this->assertFileExists($root.'/resources/js/admin/data-table.js');
    }
}
