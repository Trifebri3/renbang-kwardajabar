<?php

namespace App\Mail;

use App\Models\KwarcabForm;
use App\Models\KwarcabSubmission;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class KwarcabSubmissionCopyMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public KwarcabForm $form,
        public KwarcabSubmission $submission,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Salinan Pengisian Formulir: {$this->form->judul} ({$this->submission->kwarcab_nama})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.kwarcab-submission-copy',
        );
    }
}
