<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BackupVerificationAndDisasterRecoveryTest extends TestCase
{
    use RefreshDatabase;

    protected string $testBackupDir;

    protected string $secondaryBackupDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testBackupDir = storage_path('framework/testing/backups_' . uniqid());
        $this->secondaryBackupDir = storage_path('framework/testing/secondary_backups_' . uniqid());

        File::makeDirectory($this->testBackupDir, 0755, true, true);
        File::makeDirectory($this->secondaryBackupDir, 0755, true, true);
    }

    protected function tearDown(): void
    {
        if (File::isDirectory($this->testBackupDir)) {
            File::deleteDirectory($this->testBackupDir);
        }
        if (File::isDirectory($this->secondaryBackupDir)) {
            File::deleteDirectory($this->secondaryBackupDir);
        }

        parent::tearDown();
    }

    public function test_backup_database_command_creates_sql_dump_and_sha256_checksum(): void
    {
        $exitCode = $this->artisan('sanad:backup-database', [
            '--path' => $this->testBackupDir,
            '--filename' => 'test_backup.sql',
        ])->run();

        $this->assertEquals(0, $exitCode);

        $dumpFile = $this->testBackupDir . DIRECTORY_SEPARATOR . 'test_backup.sql';
        $checksumFile = $dumpFile . '.sha256';

        $this->assertFileExists($dumpFile);
        $this->assertFileExists($checksumFile);
        $this->assertGreaterThan(0, File::size($dumpFile));

        $recordedChecksum = trim(File::get($checksumFile));
        $actualChecksum = hash_file('sha256', $dumpFile);
        $this->assertEquals($recordedChecksum, $actualChecksum);
    }

    public function test_backup_database_replicates_to_secondary_offsite_directory(): void
    {
        $exitCode = $this->artisan('sanad:backup-database', [
            '--path' => $this->testBackupDir,
            '--secondary-path' => $this->secondaryBackupDir,
            '--filename' => 'offsite_backup.sql',
        ])->run();

        $this->assertEquals(0, $exitCode);

        $primaryDump = $this->testBackupDir . DIRECTORY_SEPARATOR . 'offsite_backup.sql';
        $secondaryDump = $this->secondaryBackupDir . DIRECTORY_SEPARATOR . 'offsite_backup.sql';
        $secondaryChecksum = $secondaryDump . '.sha256';

        $this->assertFileExists($primaryDump);
        $this->assertFileExists($secondaryDump);
        $this->assertFileExists($secondaryChecksum);
        $this->assertEquals(File::get($primaryDump), File::get($secondaryDump));
    }

    public function test_backup_database_archives_files_when_requested(): void
    {
        $exitCode = $this->artisan('sanad:backup-database', [
            '--path' => $this->testBackupDir,
            '--filename' => 'with_files.sql',
            '--include-files' => true,
        ])->run();

        $this->assertEquals(0, $exitCode);

        $zipFiles = File::glob($this->testBackupDir . DIRECTORY_SEPARATOR . 'sanad_files_backup_*.zip');
        if (class_exists(\ZipArchive::class)) {
            $this->assertNotEmpty($zipFiles);
            $this->assertFileExists($zipFiles[0] . '.sha256');
        }
    }

    public function test_verify_backup_command_succeeds_on_valid_dump(): void
    {
        $this->artisan('sanad:backup-database', [
            '--path' => $this->testBackupDir,
            '--filename' => 'valid_dump.sql',
        ])->run();

        $dumpFile = $this->testBackupDir . DIRECTORY_SEPARATOR . 'valid_dump.sql';

        $exitCode = $this->artisan('sanad:verify-backup', [
            'file' => $dumpFile,
        ])->run();

        $this->assertEquals(0, $exitCode);
    }

    public function test_verify_backup_command_detects_tampered_checksum(): void
    {
        $this->artisan('sanad:backup-database', [
            '--path' => $this->testBackupDir,
            '--filename' => 'tampered_dump.sql',
        ])->run();

        $dumpFile = $this->testBackupDir . DIRECTORY_SEPARATOR . 'tampered_dump.sql';
        $checksumFile = $dumpFile . '.sha256';

        // Fake/tamper the checksum
        File::put($checksumFile, '0000000000000000000000000000000000000000000000000000000000000000');

        $exitCode = $this->artisan('sanad:verify-backup', [
            'file' => $dumpFile,
        ])->run();

        $this->assertEquals(1, $exitCode);
    }

    public function test_verify_backup_command_rejects_empty_file(): void
    {
        $emptyFile = $this->testBackupDir . DIRECTORY_SEPARATOR . 'empty.sql';
        File::put($emptyFile, '');

        $exitCode = $this->artisan('sanad:verify-backup', [
            'file' => $emptyFile,
        ])->run();

        $this->assertEquals(1, $exitCode);
    }
}
