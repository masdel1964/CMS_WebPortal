<?php

namespace App\Services\Modules;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

class ModuleBackup
{
    public function create(string $code): string
    {
        // Web e CLI usano archivi separati, ciascuno privato al processo che lo crea.
        $root=config('modules.backup_path').'-'.PHP_SAPI;
        if (! is_dir($root) && ! mkdir($root,0700,true) && ! is_dir($root)) throw new RuntimeException('Directory backup non disponibile.');
        $path=$root.'/'.$code.'-'.now()->format('Ymd-His').'-'.Str::random(6);
        mkdir($path,0700);chmod($path,0700);
        $c=DB::connection()->getConfig();
        $process=new Process(['pg_dump','--format=custom','--no-owner','--no-privileges','--host='.$c['host'],'--port='.$c['port'],'--username='.$c['username'],'--dbname='.$c['database'],'--file='.$path.'/database.dump'],null,['PGPASSWORD'=>$c['password']??'']);
        $process->setTimeout(300);$process->mustRun();
        file_put_contents($path.'/manifest.json',json_encode(['module'=>$code,'created_at'=>now()->toIso8601String(),'sha256'=>hash_file('sha256',$path.'/database.dump')],JSON_PRETTY_PRINT));
        return $path;
    }
}
