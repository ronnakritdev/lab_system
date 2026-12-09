<?php
namespace App\Mail;

use App\Models\Borrowing;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\{Content, Envelope};
use Illuminate\Queue\SerializesModels;

class BorrowRequestedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Borrowing $borrowing) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[คำขอยืมครุภัณฑ์] {$this->borrowing->borrow_no} - {$this->borrowing->equipment->name}"
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.borrow-requested');
    }
}