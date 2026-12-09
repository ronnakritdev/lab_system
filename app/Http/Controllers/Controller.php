<?php
namespace App\Http\Controllers;

abstract class Controller
{
    // admin จัดการได้เฉพาะห้องแล็บของตัวเอง
    protected function authorizeLab($labId): void
    {
        abort_unless(auth()->user()?->isAdminOfLab($labId), 403, 'คุณไม่ใช่ผู้รับผิดชอบเครื่องมือของห้องแล็บนี้');
    }
}