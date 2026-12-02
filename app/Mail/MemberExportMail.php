<?php

namespace App\Mail;

use App\Support\Bi;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Bilingual (Indonesian + Traditional Chinese), without the sender's name. */
class MemberExportMail extends Mailable
{
    /**
     * @param  list<array{name:string,data:string,mime:string}>  $files
     * @param  list<string>  $summaryId  active filters in Indonesian
     * @param  list<string>  $summaryZh  active filters in Traditional Chinese
     */
    public function __construct(
        public array $files,
        public int $count,
        public ?string $note,
        public array $summaryId,
        public array $summaryZh,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: Bi::subject('Member list from :app', ['app' => config('app.name')]));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.member-export', with: [
            'count' => $this->count,
            'note' => $this->note,
            'summaryId' => $this->summaryId,
            'summaryZh' => $this->summaryZh,
            'fileNames' => array_column($this->files, 'name'),
        ]);
    }

    public function attachments(): array
    {
        return array_map(
            fn (array $f) => Attachment::fromData(fn () => $f['data'], $f['name'])->withMime($f['mime']),
            $this->files,
        );
    }
}
