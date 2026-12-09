<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

#[Signature('lab:mail-test {email : Email address to receive the test message}')]
#[Description('ส่งอีเมลทดสอบผ่าน SMTP ที่ตั้งค่าไว้')]
class MailTest extends Command
{
    public function handle(): int
    {
        $email = (string) $this->argument('email');

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('อีเมลปลายทางไม่ถูกต้อง');

            return self::INVALID;
        }

        try {
            Mail::raw(
                'อีเมลทดสอบจาก Lab Equipment System',
                fn ($message) => $message->to($email)->subject('[Lab System] SMTP Test'),
            );

            $this->info("ส่งอีเมลทดสอบถึง {$email} สำเร็จ");

            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);
            $this->error('ส่งอีเมลไม่สำเร็จ: '.$exception->getMessage());

            return self::FAILURE;
        }
    }
}
