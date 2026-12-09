<?php
namespace App\Mail;

use App\Models\Borrowing;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\{Attachment, Content, Envelope};
use Illuminate\Queue\SerializesModels;

class BorrowResultMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Borrowing $borrowing) {}

    public function envelope(): Envelope
    {
        $result = $this->borrowing->status === 'rejected' ? 'ไม่อนุมัติ' : 'อนุมัติแล้ว';
        return new Envelope(
            subject: "[ผลคำขอยืม: {$result}] {$this->borrowing->borrow_no} - {$this->borrowing->equipment->name}"
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.borrow-result');
    }

    public function attachments(): array
    {
        if ($this->borrowing->status === 'rejected' || ! $this->borrowing->pdf_path) return [];

        return [
            Attachment::fromStorageDisk('local', $this->borrowing->pdf_path)
                ->as("{$this->borrowing->borrow_no}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}