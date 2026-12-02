<?php

namespace App\Http\Controllers;

use App\Jobs\SendMemberExport;
use App\Services\MemberExporter;
use App\Support\MemberFilters;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class MemberExportController extends Controller
{
    public function excel(Request $request)
    {
        $exporter = new MemberExporter(MemberFilters::only(MemberFilters::fromRequest($request)), $request->user()->name);

        if ($exporter->count() > MemberExporter::MAX_EXCEL) {
            return back()->with('toast', Toast::error(__('Too many rows to export at once. Narrow the filters first.')));
        }

        return response($exporter->excel(), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$exporter->filename('xlsx').'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /** Browser-based PDF: a clean print view that opens the "Save as PDF" dialog. Needs no server software. */
    public function print(Request $request)
    {
        $exporter = new MemberExporter(MemberFilters::only(MemberFilters::fromRequest($request)), $request->user()->name);

        if ($exporter->count() > MemberExporter::MAX_PDF) {
            return redirect()->route('members.index', $request->query())
                ->with('toast', Toast::error(__('A PDF can hold up to :n members. Narrow the filters or use Excel.', ['n' => MemberExporter::MAX_PDF])));
        }

        return response()->view('exports.members-pdf', $exporter->viewData() + ['print' => true]);
    }

    public function pdf(Request $request)
    {
        // Without puppeteer installed, fall back to the print view instead of failing.
        if (! MemberExporter::serverPdfAvailable()) {
            return redirect()->route('members.export.print', $request->query());
        }

        $exporter = new MemberExporter(MemberFilters::only(MemberFilters::fromRequest($request)), $request->user()->name);

        if ($exporter->count() > MemberExporter::MAX_PDF) {
            return back()->with('toast', Toast::error(__('A PDF can hold up to :n members. Narrow the filters or use Excel.', ['n' => MemberExporter::MAX_PDF])));
        }

        try {
            $pdf = $exporter->pdf();
        } catch (\Throwable $e) {
            Log::error('PDF export failed: '.$e->getMessage());

            return back()->with('toast', Toast::error(__('The PDF could not be created. Check the Browsershot / Chrome setup on the server.')));
        }

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$exporter->filename('pdf').'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function email(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'to' => ['required', 'string', 'max:500'],
            'excel' => ['boolean'],
            'pdf' => ['boolean'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        $recipients = array_values(array_unique(array_filter(array_map('trim', preg_split('/[,;\s]+/', $input['to'])))));
        $check = Validator::make(['r' => $recipients], ['r' => ['required', 'array', 'max:10'], 'r.*' => ['email']]);
        if ($check->fails()) {
            return back()->withErrors(['to' => __('Enter up to 10 valid email addresses separated by commas.')]);
        }

        $pdf = $request->boolean('pdf') && MemberExporter::serverPdfAvailable();
        $formats = array_values(array_filter([$request->boolean('excel') ? 'excel' : null, $pdf ? 'pdf' : null]));
        if ($formats === []) {
            return back()->withErrors(['to' => __('Choose at least one format.')]);
        }

        SendMemberExport::dispatchAfterResponse(
            MemberFilters::only(MemberFilters::fromRequest($request)),
            $recipients, $formats, $input['message'] ?? null, app()->getLocale(), $request->user()->name,
        );

        return back()->with('toast', Toast::ok(__('The list is being prepared and will be emailed shortly.')));
    }
}
