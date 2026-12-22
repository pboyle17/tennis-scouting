<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Configuration;

class ConfigurationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
      $configurations = Configuration::all();
      $latestBackup = $this->latestBackup();
      return view('configurations.index', compact('configurations', 'latestBackup'));
    }

  /**
   * Find the newest backup in S3 by the timestamp in its filename (cached briefly).
   */
  private function latestBackup(): ?array
  {
      try {
          return \Cache::remember('latest_backup', now()->addMinutes(5), fn() => app(\App\Services\BackupStore::class)->latest());
      } catch (\Exception $e) {
          \Log::warning('Could not determine latest backup', ['error' => $e->getMessage()]);
          return null;
      }
  }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // The app reads a single configuration, so adding one starts from the current values
        return view('configurations.create', ['current' => Configuration::first()]);
    }

  public function store(Request $request)
  {
      // Only one configuration is ever read (Configuration::first()), so if one exists update it
      // instead of adding a second row, and keep the current value of any field left blank.
      $existing = Configuration::first();
      $request->validate(['jwt' => ($existing ? 'nullable' : 'required') . '|string', 'usta_session_cookie' => 'nullable|string']);

      if ($existing) {
          $existing->update(array_filter($request->only(['jwt', 'usta_session_cookie']), fn($value) => filled($value)));

          return redirect()->route('configurations.index')->with('success', 'Configuration updated.');
      }

      Configuration::create($request->only(['jwt', 'usta_session_cookie']));
      return redirect()->route('configurations.index')->with('success', 'Configuration created.');
  }

  public function show(Configuration $configuration)
  {
      return view('configurations.show', compact('configuration'));
  }

  public function edit(Configuration $configuration)
  {
      return view('configurations.edit', compact('configuration'));
  }

  public function update(Request $request, Configuration $configuration)
  {
      $request->validate(['jwt' => 'required|string', 'usta_session_cookie' => 'nullable|string']);
      $configuration->update($request->only(['jwt', 'usta_session_cookie']));
      return redirect()->route('configurations.index')->with('success', 'Configuration updated.');
  }

  public function destroy(Configuration $configuration)
  {
      $configuration->delete();
      return redirect()->route('configurations.index')->with('success', 'Configuration deleted.');
  }

  /**
   * Get database connection details from DATABASE_URL or default config
   */
  private function parseConnectionDetails()
  {
      // Try to get DATABASE_URL from environment
      $databaseUrl = env('DATABASE_URL');

      // If no DATABASE_URL, use default Laravel config
      if (!$databaseUrl) {
          return [
              'host' => config('database.connections.pgsql.host'),
              'port' => config('database.connections.pgsql.port'),
              'database' => config('database.connections.pgsql.database'),
              'username' => config('database.connections.pgsql.username'),
              'password' => config('database.connections.pgsql.password'),
          ];
      }

      // Parse DATABASE_URL format: postgres://username:password@host:port/database
      $url = parse_url($databaseUrl);

      return [
          'host' => $url['host'] ?? 'localhost',
          'port' => $url['port'] ?? '5432',
          'database' => ltrim($url['path'] ?? '', '/'),
          'username' => $url['user'] ?? '',
          'password' => $url['pass'] ?? '',
      ];
  }

  /**
   * Backup database and upload to S3
   */
  public function restoreFromS3Internal(Request $request)
  {
      $token = env('INTERNAL_RESTORE_TOKEN');
      if (!$token || $request->header('X-Internal-Token') !== $token) {
          abort(403);
      }

      $s3Key = $request->input('s3_key');
      if (!$s3Key || !str_starts_with($s3Key, 'backups/')) {
          abort(422, 'Invalid s3_key.');
      }

      \App\Jobs\RestoreFromS3BackupJob::dispatch($s3Key);

      \Log::info('Internal restore triggered via Lambda', ['s3_key' => $s3Key]);

      return response()->json(['queued' => true, 's3_key' => $s3Key]);
  }

  public function backupDatabase()
  {
      if (app()->isProduction()) {
          abort(403);
      }

      try {
          // Get database connection details
          $db = $this->parseConnectionDetails();
          $dbHost = $db['host'];
          $dbPort = $db['port'];
          $dbName = $db['database'];
          $dbUser = $db['username'];
          $dbPassword = $db['password'];

          $timestamp = now()->format('Y-m-d_His');
          $filename = "backup_{$dbName}_{$timestamp}.sql";
          $localPath = storage_path("app/backups/{$filename}");

          // Ensure backup directory exists
          if (!file_exists(storage_path('app/backups'))) {
              mkdir(storage_path('app/backups'), 0755, true);
          }

          // Set PGPASSWORD environment variable
          putenv("PGPASSWORD={$dbPassword}");

          // Create database dump using pg_dump, excluding personal equipment tables
          $command = sprintf(
              'pg_dump -h %s -p %s -U %s -d %s -F c --exclude-table=rackets --exclude-table=string_jobs -f %s 2>&1',
              escapeshellarg($dbHost),
              escapeshellarg($dbPort),
              escapeshellarg($dbUser),
              escapeshellarg($dbName),
              escapeshellarg($localPath)
          );

          exec($command, $output, $returnCode);

          // Clear PGPASSWORD
          putenv('PGPASSWORD');

          if ($returnCode !== 0) {
              \Log::error('Database backup failed', [
                  'command' => $command,
                  'output' => $output,
                  'return_code' => $returnCode
              ]);
              return redirect()->route('configurations.index')->with('error', 'Database backup failed: ' . implode("\n", $output));
          }

          // Upload to S3
          $s3Path = "backups/{$filename}";
          \Storage::disk('s3')->put($s3Path, file_get_contents($localPath));

          // Delete local backup file
          unlink($localPath);

          \Cache::forget('latest_backup');

          $message = "Database backup uploaded successfully to S3: {$filename}";
          \Log::info($message);

          return redirect()->route('configurations.index')->with('success', $message);

      } catch (\Exception $e) {
          \Log::error('Database backup error', [
              'error' => $e->getMessage(),
              'trace' => $e->getTraceAsString()
          ]);

          return redirect()->route('configurations.index')->with('error', 'Database backup failed: ' . $e->getMessage());
      }
  }

  /**
   * List all available backups from S3
   */
  public function listBackups()
  {
      try {
          // List all backup files in S3
          $files = \Storage::disk('s3')->files('backups');

          if (empty($files)) {
              return redirect()->route('configurations.index')->with('error', 'No backup files found in S3.');
          }

          // Sort files by name (which includes timestamp) to get newest first
          rsort($files);

          $backups = [];
          foreach ($files as $file) {
              $filename = basename($file);

              // Parse timestamp from filename (format: env_backup_dbname_Y-m-d_His.sql)
              preg_match('/backup_.*?_(\d{4}-\d{2}-\d{2}_\d{6})/', $filename, $matches);
              $dateStr = 'Unknown';
              if (isset($matches[1])) {
                  $date = \DateTime::createFromFormat('Y-m-d_His', $matches[1]);
                  if ($date) {
                      $dateStr = $date->format('M d, Y g:i A');
                  }
              }

              // Get file size
              $size = \Storage::disk('s3')->size($file);
              $sizeFormatted = $this->formatBytes($size);

              $backups[] = [
                  'path' => $file,
                  'filename' => $filename,
                  'date' => $dateStr,
                  'size' => $sizeFormatted,
              ];
          }

          return redirect()->route('configurations.index')->with('backups', $backups);

      } catch (\Exception $e) {
          \Log::error('Failed to list backups', [
              'error' => $e->getMessage(),
              'trace' => $e->getTraceAsString()
          ]);

          return redirect()->route('configurations.index')->with('error', 'Failed to list backups: ' . $e->getMessage());
      }
  }

  /**
   * Format bytes to human readable format
   */
  private function formatBytes($bytes, $precision = 2)
  {
      $units = ['B', 'KB', 'MB', 'GB', 'TB'];

      for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
          $bytes /= 1024;
      }

      return round($bytes, $precision) . ' ' . $units[$i];
  }

  public function deleteBackup(Request $request)
  {
      if (app()->isProduction()) {
          abort(403);
      }

      $s3Key = $request->input('s3_key');
      if (!$s3Key || !str_starts_with($s3Key, 'backups/')) {
          return redirect()->route('configurations.index')->with('error', 'Invalid backup path.');
      }

      \Storage::disk('s3')->delete($s3Key);
      \Cache::forget('latest_backup');
      \Log::info("Backup deleted from S3: {$s3Key}");

      return redirect()->route('configurations.index')->with('success', 'Backup deleted: ' . basename($s3Key));
  }

  /**
   * Restore database from selected S3 backup
   */
  public function restoreDatabase(Request $request)
  {
      try {
          $backupFile = $request->input('filename');

          if (!$backupFile) {
              return redirect()->route('configurations.index')->with('error', 'No backup file specified.');
          }

          \Log::info('Restoring database from backup', ['file' => $backupFile]);

          // Get database connection details
          $db = $this->parseConnectionDetails();
          $dbHost = $db['host'];
          $dbPort = $db['port'];
          $dbName = $db['database'];
          $dbUser = $db['username'];
          $dbPassword = $db['password'];

          // Create local path for downloaded backup
          $filename = basename($backupFile);
          $localPath = storage_path("app/backups/{$filename}");

          // Ensure backup directory exists
          if (!file_exists(storage_path('app/backups'))) {
              mkdir(storage_path('app/backups'), 0755, true);
          }

          // Download backup from S3
          $backupContent = \Storage::disk('s3')->get($backupFile);
          file_put_contents($localPath, $backupContent);

          \Log::info('Downloaded backup from S3', ['local_path' => $localPath]);

          // Drop all connections to the database
          \DB::disconnect('pgsql');

          // Set PGPASSWORD environment variable
          putenv("PGPASSWORD={$dbPassword}");

          // Terminate existing connections (requires superuser or database owner privileges)
          $terminateCommand = sprintf(
              "psql -h %s -p %s -U %s -d postgres -c \"SELECT pg_terminate_backend(pg_stat_activity.pid) FROM pg_stat_activity WHERE pg_stat_activity.datname = %s AND pid <> pg_backend_pid();\" 2>&1",
              escapeshellarg($dbHost),
              escapeshellarg($dbPort),
              escapeshellarg($dbUser),
              escapeshellarg($dbName)
          );
          exec($terminateCommand, $terminateOutput, $terminateReturnCode);

          // Drop foreign key constraints from excluded tables (rackets, string_jobs) so players table can be restored
          // Without this, pg_restore cannot drop/recreate the players table because rackets depends on it
          $dropFkCommand = sprintf(
              "psql -h %s -p %s -U %s -d %s -c \"ALTER TABLE IF EXISTS rackets DROP CONSTRAINT IF EXISTS rackets_player_id_foreign; ALTER TABLE IF EXISTS string_jobs DROP CONSTRAINT IF EXISTS string_jobs_racket_id_foreign;\" 2>&1",
              escapeshellarg($dbHost),
              escapeshellarg($dbPort),
              escapeshellarg($dbUser),
              escapeshellarg($dbName)
          );
          exec($dropFkCommand, $dropFkOutput, $dropFkReturnCode);
          \Log::info('Dropped foreign key constraints from excluded tables', ['output' => $dropFkOutput, 'return_code' => $dropFkReturnCode]);

          // Generate table of contents from backup, filtering out rackets and string_jobs tables
          // This preserves equipment data during restores
          $tocPath = storage_path('app/backups/toc.txt');
          $filteredTocPath = storage_path('app/backups/toc_filtered.txt');

          // Get list of objects in backup
          $listCommand = sprintf(
              'pg_restore -l %s 2>&1',
              escapeshellarg($localPath)
          );
          exec($listCommand, $tocOutput, $listReturnCode);

          // Filter out rackets and string_jobs tables
          $filteredToc = array_filter($tocOutput, function($line) {
              // Exclude lines that reference rackets or string_jobs tables (including sequences)
              return !preg_match('/rackets/', $line) && !preg_match('/string_jobs/', $line);
          });
          file_put_contents($filteredTocPath, implode("\n", $filteredToc));

          \Log::info('Generated filtered TOC for restore', [
              'original_lines' => count($tocOutput),
              'filtered_lines' => count($filteredToc)
          ]);

          // Restore database using filtered list
          // --clean: clean (drop) database objects before recreating
          // --if-exists: use IF EXISTS when dropping objects
          // --no-owner: skip restoration of object ownership
          // --no-privileges: skip restoration of access privileges (ACL)
          // -L: use filtered list to exclude rackets and string_jobs tables
          $restoreCommand = sprintf(
              'pg_restore -h %s -p %s -U %s -d %s --clean --if-exists --no-owner --no-privileges -L %s -v %s 2>&1',
              escapeshellarg($dbHost),
              escapeshellarg($dbPort),
              escapeshellarg($dbUser),
              escapeshellarg($dbName),
              escapeshellarg($filteredTocPath),
              escapeshellarg($localPath)
          );

          exec($restoreCommand, $restoreOutput, $restoreReturnCode);

          // Clean up TOC file
          if (file_exists($filteredTocPath)) {
              unlink($filteredTocPath);
          }

          // Delete orphaned rackets (rackets referencing players that no longer exist after restore)
          $cleanupOrphansCommand = sprintf(
              "psql -h %s -p %s -U %s -d %s -c \"DELETE FROM string_jobs WHERE racket_id IN (SELECT r.id FROM rackets r LEFT JOIN players p ON r.player_id = p.id WHERE p.id IS NULL); DELETE FROM rackets WHERE player_id NOT IN (SELECT id FROM players);\" 2>&1",
              escapeshellarg($dbHost),
              escapeshellarg($dbPort),
              escapeshellarg($dbUser),
              escapeshellarg($dbName)
          );
          exec($cleanupOrphansCommand, $cleanupOrphansOutput, $cleanupOrphansReturnCode);
          \Log::info('Cleaned up orphaned rackets/string_jobs', ['output' => $cleanupOrphansOutput, 'return_code' => $cleanupOrphansReturnCode]);

          // Reset sequences for preserved tables so inserts don't conflict with existing IDs
          $resetSeqCommand = sprintf(
              "psql -h %s -p %s -U %s -d %s -c \"SELECT setval('rackets_id_seq', COALESCE((SELECT MAX(id) FROM rackets), 0) + 1, false); SELECT setval('string_jobs_id_seq', COALESCE((SELECT MAX(id) FROM string_jobs), 0) + 1, false);\" 2>&1",
              escapeshellarg($dbHost),
              escapeshellarg($dbPort),
              escapeshellarg($dbUser),
              escapeshellarg($dbName)
          );
          exec($resetSeqCommand, $resetSeqOutput, $resetSeqReturnCode);
          \Log::info('Reset sequences for preserved tables', ['output' => $resetSeqOutput, 'return_code' => $resetSeqReturnCode]);

          // Re-add foreign key constraints to excluded tables
          $addFkCommand = sprintf(
              "psql -h %s -p %s -U %s -d %s -c \"ALTER TABLE rackets ADD CONSTRAINT rackets_player_id_foreign FOREIGN KEY (player_id) REFERENCES players(id) ON DELETE CASCADE; ALTER TABLE string_jobs ADD CONSTRAINT string_jobs_racket_id_foreign FOREIGN KEY (racket_id) REFERENCES rackets(id) ON DELETE CASCADE;\" 2>&1",
              escapeshellarg($dbHost),
              escapeshellarg($dbPort),
              escapeshellarg($dbUser),
              escapeshellarg($dbName)
          );
          exec($addFkCommand, $addFkOutput, $addFkReturnCode);
          \Log::info('Re-added foreign key constraints to excluded tables', ['output' => $addFkOutput, 'return_code' => $addFkReturnCode]);

          // Clear PGPASSWORD
          putenv('PGPASSWORD');

          // Delete local backup file
          unlink($localPath);

          // Reconnect to database
          \DB::purge('pgsql');
          \DB::reconnect('pgsql');

          if ($restoreReturnCode !== 0) {
              \Log::error('Database restore failed', [
                  'command' => $restoreCommand,
                  'output' => $restoreOutput,
                  'return_code' => $restoreReturnCode
              ]);
              return redirect()->route('configurations.index')->with('error', 'Database restore encountered issues. Check logs for details.');
          }

          $message = "Database successfully restored from S3 backup: {$filename}";
          \Log::info($message);

          return redirect()->route('configurations.index')->with('success', $message);

      } catch (\Exception $e) {
          \Log::error('Database restore error', [
              'error' => $e->getMessage(),
              'trace' => $e->getTraceAsString()
          ]);

          // Try to reconnect to database
          try {
              \DB::purge('pgsql');
              \DB::reconnect('pgsql');
          } catch (\Exception $reconnectError) {
              \Log::error('Failed to reconnect to database', ['error' => $reconnectError->getMessage()]);
          }

          return redirect()->route('configurations.index')->with('error', 'Database restore failed: ' . $e->getMessage());
      }
  }
}
