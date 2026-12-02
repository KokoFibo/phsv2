<?php

namespace App\Jobs;

use App\Mail\MemberExportMail;
use App\Services\MemberExporter;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Dispatched after the HTTP response, so no queue worker is required. */
class SendMemberExport
{
    use Dispatchable;

    /**
     * @param  list<string>  $to
     * @param  list<string>  $formats  excel|pdf
     */
    public function __construct(
        private array $filters,
        private array $to,
        private array $formats,
        private ?string $note,
        private string $locale,
        private ?string $exportedBy = null,
    ) {
    }

    public function handle(): void
    {
        app()->setLocale($this->locale);
        $exporter = new MemberExporter($this->filters, $this->exportedBy);
        $files = [];

        try {
            if (in_array('excel', $this->formats, true)) {
                $files[] = ['name' => $exporter->filename('xlsx'), 'data' => $exporter->excel(), 'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'];
            }
            if (in_array('pdf', $this->formats, true)) {
                $files[] = ['name' => $exporter->filename('pdf'), 'data' => $exporter->pdf(), 'mime' => 'application/pdf'];
            }
        } catch (\Throwable $e) {
            Log::error('Member export e-mail failed: '.$e->getMessage());
            // still send what was generated (e.g. Excel when PDF rendering is unavailable)
        }

        if ($files === []) {
            return;
        }

        Mail::to($this->to)->send(new MemberExportMail($files, $exporter->count(), $this->note, $exporter->summary('id'), $exporter->summary('zh_TW')));
    }
}
