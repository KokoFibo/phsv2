<?php

namespace App\Http\Controllers;

use App\Services\Import\LegacyImporter;
use App\Services\Import\SpreadsheetImporter;
use App\Services\MemberExporter;
use App\Support\Lookups;
use App\Support\Toast;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ImportController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Import/Index', ['limit' => self::uploadLimit()]);
    }

    /** Largest file (bytes) PHP will accept: the smaller of upload_max_filesize and post_max_size. */
    public static function uploadLimit(): int
    {
        return min(self::iniBytes((string) ini_get('upload_max_filesize')), self::iniBytes((string) ini_get('post_max_size')));
    }

    private static function iniBytes(string $v): int
    {
        $v = trim($v);
        $n = (int) $v;
        if ($v === '' || $n <= 0) {
            return PHP_INT_MAX;
        }

        return match (strtolower(substr($v, -1))) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }

    private function uploadMessages(): array
    {
        return ['file.uploaded' => __('The file could not be uploaded. The server accepts at most :limit — raise upload_max_filesize and post_max_size in php.ini, or run the artisan command instead.', [
            'limit' => ini_get('upload_max_filesize'),
        ])];
    }

    public function template()
    {
        return response(MemberExporter::template(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="phs-import-template.xlsx"',
        ]);
    }

    /**
     * Chunked upload: the browser sends the file in small pieces (default ~1 MB) so that PHP's
     * upload_max_filesize / post_max_size never have to be raised. Pieces are kept per upload id.
     */
    public function chunk(Request $request): JsonResponse
    {
        $maxKb = (int) floor(min(self::uploadLimit(), 8 * 1024 * 1024) / 1024);

        $data = $request->validate([
            'upload_id' => ['required', 'string', 'regex:/^[a-f0-9]{32}$/'],
            'index' => ['required', 'integer', 'min:0', 'max:20000'],
            'total' => ['required', 'integer', 'min:1', 'max:20000'],
            'chunk' => ['required', 'file', 'max:'.max($maxKb, 16)],
        ], $this->uploadMessages());

        $this->prune();
        $dir = $this->chunkDir($data['upload_id']);
        File::ensureDirectoryExists($dir);
        $request->file('chunk')->move($dir, $data['index'].'.part');

        return response()->json(['ok' => true, 'index' => (int) $data['index']]);
    }

    /** Joins the pieces into one file and returns a token for the import step. */
    public function finish(Request $request): JsonResponse
    {
        $data = $request->validate([
            'upload_id' => ['required', 'string', 'regex:/^[a-f0-9]{32}$/'],
            'total' => ['required', 'integer', 'min:1', 'max:20000'],
            'name' => ['required', 'string', 'max:255'],
            'kind' => ['required', 'in:sheet,legacy'],
        ]);

        $allowed = $data['kind'] === 'legacy' ? ['sql', 'txt'] : ['xlsx', 'xls', 'csv', 'txt'];
        $maxBytes = $data['kind'] === 'legacy' ? 100 * 1024 * 1024 : 10 * 1024 * 1024;
        $ext = strtolower(pathinfo($data['name'], PATHINFO_EXTENSION));
        if (! in_array($ext, $allowed, true)) {
            return response()->json(['message' => __('File type not allowed. Use: :types', ['types' => implode(', ', $allowed)])], 422);
        }

        $dir = $this->chunkDir($data['upload_id']);
        for ($i = 0; $i < $data['total']; $i++) {
            if (! is_file("{$dir}/{$i}.part")) {
                return response()->json(['message' => __('The upload is incomplete. Please try again.')], 422);
            }
        }

        $token = Str::random(40).'.'.$ext;
        $target = $this->importDir().'/'.$token;
        $out = fopen($target, 'wb');
        $size = 0;
        for ($i = 0; $i < $data['total']; $i++) {
            $in = fopen("{$dir}/{$i}.part", 'rb');
            $size += stream_copy_to_stream($in, $out);
            fclose($in);
        }
        fclose($out);
        File::deleteDirectory($dir);

        if ($size > $maxBytes) {
            @unlink($target);

            return response()->json(['message' => __('File too large. The maximum is :size MB.', ['size' => (int) ($maxBytes / 1024 / 1024)])], 422);
        }

        return response()->json(['token' => $token, 'size' => $size]);
    }

    /** Step 1 (mode=preview) validates the uploaded file; step 2 (mode=commit) imports it. */
    public function spreadsheet(Request $request): RedirectResponse
    {
        $request->validate([
            'mode' => ['required', 'in:preview,commit'],
            'token' => ['required', 'string', 'regex:/^[A-Za-z0-9]{40}\.(xlsx|xls|csv|txt)$/'],
            'create_missing' => ['boolean'],
            'skip_duplicates' => ['boolean'],
        ]);

        $path = $this->importDir().'/'.$request->input('token');
        if (! is_file($path)) {
            return back()->with('toast', Toast::error(__('The uploaded file expired. Please upload it again.')));
        }

        $importer = new SpreadsheetImporter($request->boolean('create_missing'), $request->boolean('skip_duplicates'));

        try {
            if ($request->input('mode') === 'preview') {
                $r = $importer->run($path, commit: false, userId: $request->user()->id);

                return back()->with('import', ['type' => 'sheet-preview', 'token' => $request->input('token')] + $r);
            }

            $r = $importer->run($path, commit: true, userId: $request->user()->id);
            @unlink($path);
            Lookups::forgetAll(); // bulk inserts bypass model events

            return back()->with('import', ['type' => 'sheet-done', 'created' => $r['created'], 'skipped' => $r['duplicates'], 'failed' => $r['invalid']])
                ->with('toast', Toast::ok(__(':n members imported.', ['n' => $r['created']])));
        } catch (\Throwable $e) {
            Log::warning('Spreadsheet import failed: '.$e->getMessage());

            return back()->with('toast', Toast::error(__('The file could not be read. Make sure it is a valid Excel or CSV file based on the template.')));
        }
    }

    public function legacy(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string', 'regex:/^[A-Za-z0-9]{40}\.(sql|txt)$/'],
            'mode' => ['required', 'in:merge,replace'],
            'users' => ['boolean'],
        ]);

        $path = $this->importDir().'/'.$request->input('token');
        if (! is_file($path)) {
            return back()->with('toast', Toast::error(__('The uploaded file expired. Please upload it again.')));
        }

        @set_time_limit(0);
        @ini_set('memory_limit', '1024M');

        try {
            $r = (new LegacyImporter())->run($path, $request->input('mode'), $request->boolean('users'));
        } catch (\Throwable $e) {
            Log::warning('Legacy import failed: '.$e->getMessage());

            return back()->with('toast', Toast::error(__('Import failed: :reason', ['reason' => mb_substr($e->getMessage(), 0, 200)])));
        } finally {
            @unlink($path);
            Lookups::forgetAll(); // rows were written with the query builder, bypassing model events
        }

        return back()->with('import', ['type' => 'legacy', 'tables' => $r['tables'], 'warnings' => $r['warnings']])
            ->with('toast', Toast::ok(__('Database imported.')));
    }

    private function importDir(): string
    {
        $dir = storage_path('app/private/imports');
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    private function chunkDir(string $id): string
    {
        return $this->importDir().'/chunks/'.$id;
    }

    /** Remove abandoned uploads older than a day. */
    private function prune(): void
    {
        foreach (File::glob($this->importDir().'/*') as $path) {
            if (basename($path) !== 'chunks' && is_file($path) && filemtime($path) < time() - 86400) {
                @unlink($path);
            }
        }
        File::ensureDirectoryExists($this->importDir().'/chunks');
        foreach (File::directories($this->importDir().'/chunks') as $dir) {
            if (filemtime($dir) < time() - 86400) {
                File::deleteDirectory($dir);
            }
        }
    }
}
