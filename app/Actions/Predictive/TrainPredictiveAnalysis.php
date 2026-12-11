<?php

namespace App\Actions\Predictive;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

class TrainPredictiveAnalysis
{
    public function __construct(private PredictiveDataset $dataset) {}

    /** @return array{source: string, as_of: string, ready: int, insufficient: int} */
    public function run(): array
    {
        $source = PredictiveDataset::source();
        $lock = Cache::lock('predictive:training:'.$source, 1200);
        if (! $lock->get()) {
            throw new RuntimeException('Ya se está entrenando en esta base.');
        }

        $temporary = [];
        $published = false;
        $model = null;
        try {
            $python = $this->checkedPath((string) config('predictive.python'));
            $script = $this->checkedPath(base_path('analytics/forecast.py'));
            $modelRoot = PHP_OS_FAMILY === 'Windows'
                ? base_path($source === 'demo' ? '_local/demostracion/analitica' : '_local/analitica/real')
                : storage_path('app/predictive/'.$source);
            $tmp = $this->directory($modelRoot.'/tmp');
            $models = $this->directory($modelRoot.'/models');
            $profile = $this->directory($modelRoot.'/profile');
            if (! is_file($python) || ! is_executable($python)) {
                throw new RuntimeException('Prepara el entorno virtual de Python según el README y comprueba PREDICTIVE_PYTHON.');
            }

            $id = (string) Str::uuid();
            $temporary = [$tmp.'/'.$id.'-in.json', $tmp.'/'.$id.'-out.json'];
            [$input, $output] = $temporary;
            $modelFile = $id.'.joblib';
            $model = $models.'/'.$modelFile;
            $dataset = $this->dataset->export();
            File::put($input, json_encode($dataset, JSON_THROW_ON_ERROR));

            $environment = array_fill_keys(array_keys(getenv() + $_SERVER + $_ENV), false);
            $environment = array_replace($environment, [
                'PATH' => dirname($python),
                'TEMP' => $tmp, 'TMP' => $tmp, 'TMPDIR' => $tmp,
                'HOME' => $profile, 'XDG_CACHE_HOME' => $profile.'/cache',
                'OPENBLAS_NUM_THREADS' => '1', 'OMP_NUM_THREADS' => '1',
                'MKL_NUM_THREADS' => '1', 'NUMEXPR_NUM_THREADS' => '1',
            ]);
            if (PHP_OS_FAMILY === 'Windows') {
                $windows = (string) getenv('SystemRoot');
                $environment = array_replace($environment, [
                    'SystemRoot' => $windows, 'windir' => $windows,
                    'PATH' => dirname($python).PATH_SEPARATOR.$windows.'/System32',
                    'USERPROFILE' => $profile, 'HOMEDRIVE' => substr($profile, 0, 2), 'HOMEPATH' => substr($profile, 2),
                    'APPDATA' => $this->directory($profile.'/AppData/Roaming'),
                    'LOCALAPPDATA' => $this->directory($profile.'/AppData/Local'),
                ]);
            }
            (new Process([$python, '-I', '-B', $script, '--input', $input, '--output', $output, '--models', $model],
                $tmp, $environment, timeout: 900))->mustRun();

            $result = json_decode(File::get($output), true, flags: JSON_THROW_ON_ERROR);
            $expected = array_map(fn (array $item): array => [$item['scope'], $item['entity_id']], $dataset['series']);
            $actual = array_map(fn (array $item): array => [$item['scope'], $item['entity_id']], $result['series']);
            $ready = count(array_filter($result['series'], fn (array $item): bool => $item['status'] === 'ready'));
            if ($result['source'] !== $source || $result['as_of'] !== $dataset['as_of']
                || $actual !== $expected || ($ready > 0 && ! is_file($model))) {
                throw new RuntimeException('El resultado de Python no coincide con la ejecución solicitada.');
            }

            $previous = DB::transaction(function () use ($source, $result, $ready, $modelFile): ?string {
                $run = DB::table('predictive_runs')->where('source', $source)->first(['id', 'model_path']);
                DB::table('predictive_runs')->upsert([[
                    'source' => $source,
                    'as_of' => $result['as_of'],
                    'trained_at' => now(),
                    'min_days' => $result['min_days'],
                    'min_activity' => $result['min_activity'],
                    'model_path' => $ready > 0 ? $modelFile : null,
                ]], ['source'], ['as_of', 'trained_at', 'min_days', 'min_activity', 'model_path']);
                $runId = $run->id ?? DB::table('predictive_runs')->where('source', $source)->value('id');
                DB::table('predictive_series')->where('predictive_run_id', $runId)->delete();

                foreach (array_chunk($result['series'], 100) as $chunk) {
                    DB::table('predictive_series')->insert(array_map(fn (array $item): array => [
                        'predictive_run_id' => $runId,
                        'scope' => $item['scope'],
                        'entity_id' => $item['entity_id'],
                        'result' => json_encode($item, JSON_THROW_ON_ERROR),
                    ], $chunk));
                }

                return $run->model_path ?? null;
            });
            $published = true;
            if ($previous !== null && basename($previous) === $previous
                && Str::isUuid(pathinfo($previous, PATHINFO_FILENAME)) && str_ends_with($previous, '.joblib')) {
                File::delete($models.'/'.$previous);
            }

            return ['source' => $source, 'as_of' => $dataset['as_of'], 'ready' => $ready, 'insufficient' => count($actual) - $ready];
        } finally {
            File::delete($temporary);
            if (! $published && $model !== null) {
                File::delete($model);
            }
            $lock->release();
        }
    }

    private function directory(string $path): string
    {
        $path = $this->checkedPath($path);
        File::ensureDirectoryExists($path);

        return $this->checkedPath($path);
    }

    private function checkedPath(string $path): string
    {
        if (PHP_OS_FAMILY !== 'Windows') {
            if (! str_starts_with($path, '/')) {
                throw new RuntimeException('La analítica requiere rutas absolutas.');
            }

            return $path;
        }

        $root = 'D:/VACACIONES2027/ARTESANIA_ECOMMERCE';
        $path = str_replace('\\', '/', $path);
        if (! str_starts_with(strtolower($path), strtolower($root).'/')
            || preg_match('~(?:^|/)\.\.?(?:/|$)~', $path)) {
            throw new RuntimeException('La analítica requiere rutas dentro del proyecto en D:.');
        }

        for ($current = $path; strlen($current) >= strlen($root); $current = dirname($current)) {
            $resolved = realpath($current);
            if (is_link($current) || ($resolved !== false && strcasecmp($current, str_replace('\\', '/', $resolved)) !== 0)) {
                throw new RuntimeException('Ruta de analítica con redirección inesperada: '.$current);
            }
        }

        return $path;
    }
}
