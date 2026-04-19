<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use ZipArchive;
use Illuminate\Support\Carbon;

class BackupDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:backup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Creates a compressed ZIP backup of the SQLite database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $dbPath = database_path('database.sqlite');
        
        if (!file_exists($dbPath)) {
            $this->error("Database file not found at: {$dbPath}");
            return Command::FAILURE;
        }

        $backupDir = storage_path('app/backups');
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $timestamp = Carbon::now()->format('Y_m_d_His');
        $zipPath = $backupDir . '/backup_hostalapp_' . $timestamp . '.zip';

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE) === TRUE) {
            $zip->addFile($dbPath, 'database.sqlite');
            $zip->close();
            
            $this->info("Backup created successfully at: {$zipPath}");
            
            // Log the audit
            \App\Models\AuditLog::log(
                'backup_created',
                'system',
                $zipPath,
                ['file' => basename($zipPath)]
            );
            
            return Command::SUCCESS;
        } else {
            $this->error('Failed to create ZIP archive.');
            return Command::FAILURE;
        }
    }
}
