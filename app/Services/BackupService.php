<?php
namespace App\Services;
use Illuminate\Support\Facades\{DB,Crypt,Storage};
/** Development backup, not a substitute for managed production backups. */
final class BackupService {
    public function lastSuccess():?string { $disk=Storage::disk('local');$file='fms-backup/last-success.txt';return $disk->exists($file)?trim($disk->get($file)):null; }
    public function create():string {
        if(DB::connection()->getDriverName()!=='sqlite')throw new \RuntimeException('Configure managed MySQL backup before production.');
        $disk=Storage::disk('local');$disk->makeDirectory('fms-backup');$temporary=$disk->path('fms-backup/'.bin2hex(random_bytes(16)).'.tmp');
        try{DB::connection()->getPdo()->exec('VACUUM INTO '.DB::connection()->getPdo()->quote($temporary));if(filesize($temporary)>50*1024*1024)throw new \RuntimeException('Use a managed backup for databases over 50 MB.');$raw=file_get_contents($temporary);if($raw===false)throw new \RuntimeException('Backup read failed.');$file='fms-backup/'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.enc';if(!$disk->put($file,Crypt::encryptString(base64_encode($raw))))throw new \RuntimeException('Backup write failed.');if(!$disk->put('fms-backup/last-success.txt',now()->toIso8601String()))throw new \RuntimeException('Backup status write failed.');return $file;}finally{if(is_file($temporary))unlink($temporary);}
    }
}
