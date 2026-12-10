<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\Advert;
use App\Models\ExportLog;
use App\Models\User;
use App\Services\AdvertExportService;
use Database\Seeders\LoadTestSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BenchmarkExport extends Command
{
    protected $signature = 'market:benchmark-export';

    protected $description = 'Безопасная нагрузочная проверка: 50 000 строк, сортировка и 128 МБ (только тестовая БД)';

    public function handle(): int
    {
        if (! app()->environment('testing') || DB::connection()->getDatabaseName() !== 'geek_market_v3_test') {
            $this->error('Разрешено только в geek_market_v3_test с --env=testing.');

            return self::FAILURE;
        }
        if (app()->bound('debugbar')) {
            app('debugbar')->disable();
        }
        DB::connection()->disableQueryLog();
        $start = microtime(true);
        $before = Advert::count();
        $this->call('db:seed', ['--class' => LoadTestSeeder::class, '--force' => true]);
        $seedSeconds = round(microtime(true) - $start, 3);
        $moderator = User::where('role', Role::Moderator)->firstOrFail();
        $results = [];
        foreach (['price' => 'asc', 'views' => 'desc'] as $field => $direction) {
            $start = microtime(true);
            $rows = 0;
            $previous = null;
            $handle = fopen('php://temp/maxmemory:1048576', 'w+');
            // Consume output as it is streamed; never concatenate the entire export.
            ob_start(function (string $buffer) use ($handle) {
                fwrite($handle, $buffer);

                return '';
            }, 65536);
            app(AdvertExportService::class)->download(['sort' => $field, 'direction' => $direction], $moderator)->sendContent();
            ob_end_flush();
            rewind($handle);
            fgetcsv($handle, 0, ';', '"', '');
            $expected = DB::table('adverts')->orderBy($field, $direction)->orderBy('id', $direction)->select('id')->lazy(500)->getIterator();
            $expected->rewind();
            while (($row = fgetcsv($handle, 0, ';', '"', '')) !== false) {
                if (count($row) !== 10) {
                    throw new \RuntimeException('CSV: неверное число столбцов.');
                }
                if (! $expected->valid() || (int) $row[0] !== $expected->current()->id) {
                    throw new \RuntimeException('CSV: порядок ID не совпал с сортировкой БД.');
                }
                $expected->next();
                // Also verify the visible price and stable ID directly from the CSV.
                if ($field === 'price') {
                    $key = [(int) str_replace('.', '', $row[3]), (int) $row[0]];
                    if ($previous !== null && $previous > $key) {
                        throw new \RuntimeException('CSV: нарушен порядок цены/ID.');
                    }
                    $previous = $key;
                }
                $rows++;
            }
            fclose($handle);
            if ($rows !== $before + 50000) {
                throw new \RuntimeException('CSV: потеря строк.');
            }
            $log = ExportLog::latest('id')->firstOrFail();
            if ($log->row_count !== $rows) {
                throw new \RuntimeException('Журнал экспорта не совпал с CSV.');
            }
            $results[] = ['sort' => $field, 'direction' => $direction, 'rows' => $rows, 'seconds' => round(microtime(true) - $start, 3)];
        }
        $result = ['database' => DB::connection()->getDatabaseName(), 'memory_limit' => ini_get('memory_limit'), 'seed_rows' => 50000, 'seed_seconds' => $seedSeconds, 'peak_memory_bytes' => memory_get_peak_usage(true), 'exports' => $results];
        file_put_contents(storage_path('logs/load-benchmark.json'), json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return $seedSeconds <= 120 ? self::SUCCESS : self::FAILURE;
    }
}
