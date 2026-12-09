<?php
namespace App\Mail;

use App\Models\Equipment;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\{Content, Envelope};
use Illuminate\Queue\SerializesModels;

class CalibrationReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Equipment $equipment) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "[แจ้งเตือนสอบเทียบ] {$this->equipment->asset_code} - {$this->equipment->name}");
    }

    public function content(): Content
    {
        return new Content(view: 'emails.calibration-reminder');
    }
}