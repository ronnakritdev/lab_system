<?php
namespace Database\Seeders;

use App\Models\{Lab, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $adminSeedPassword = config('app.admin_seed_password');

        if (! is_string($adminSeedPassword) || trim($adminSeedPassword) === '') {
            throw new RuntimeException('LAB_ADMIN_SEED_PASSWORD must be set before seeding admin users.');
        }

        $labs = [
            ['FAB', 'FABRICATION LAB',
             'ให้บริการออกแบบและขึ้นรูปชิ้นงานต้นแบบ สนับสนุนงานวิจัยด้านวิศวกรรมและนวัตกรรม',
             ['การขึ้นรูปชิ้นงานด้วย 3D Printing', 'งาน CNC และ Laser Cutting', 'การพัฒนาต้นแบบผลิตภัณฑ์ (Prototype)']],
            ['CCUS', 'CCUS LAB',
             'วิจัยและพัฒนาเทคโนโลยีการดักจับ ใช้ประโยชน์ และกักเก็บคาร์บอนไดออกไซด์',
             ['เทคโนโลยีดักจับ CO₂ (Carbon Capture)', 'การเปลี่ยน CO₂ เป็นผลิตภัณฑ์มูลค่าสูง', 'การวิเคราะห์ก๊าซและการกักเก็บคาร์บอน']],
            ['HYD', 'HYDROGEN LAB',
             'วิจัยการผลิต การกักเก็บ และการใช้ประโยชน์จากไฮโดรเจนเพื่อพลังงานสะอาด',
             ['การผลิตไฮโดรเจนด้วย Electrolyzer', 'เซลล์เชื้อเพลิง (Fuel Cell)', 'ระบบกักเก็บและความปลอดภัยไฮโดรเจน']],
            ['GRID', 'GRID MODERNIZATION LAB',
             'พัฒนาเทคโนโลยีโครงข่ายไฟฟ้าสมัยใหม่ รองรับพลังงานหมุนเวียนและระบบกักเก็บพลังงาน',
             ['Smart Grid และ Microgrid', 'ระบบกักเก็บพลังงาน (BESS)', 'การเชื่อมต่อพลังงานหมุนเวียนเข้าระบบไฟฟ้า']],
            ['DRA', 'DRONE, ROBOTICS and AI LAB',
             'วิจัยและพัฒนาโดรน หุ่นยนต์ และปัญญาประดิษฐ์เพื่อการตรวจสอบและงานอัตโนมัติ',
             ['โดรนสำหรับงานสำรวจและตรวจสอบ', 'หุ่นยนต์อัตโนมัติ', 'Computer Vision และ Machine Learning']],
            ['AAT', 'ADVANCED APPLICATION TECHNOLOGY LAB',
             'ประยุกต์ใช้เทคโนโลยีขั้นสูงเพื่อแก้ปัญหาและเพิ่มประสิทธิภาพการดำเนินงาน',
             ['IoT และระบบตรวจวัดอัจฉริยะ', 'การทดสอบและวิเคราะห์วัสดุ', 'การประยุกต์ใช้เทคโนโลยีดิจิทัล']],
        ];

        foreach ($labs as [$code, $name, $objective, $topics]) {
            $lab = Lab::updateOrCreate(['code' => $code], [
                'name'            => $name,
                'slug'            => Str::slug($name),
                'objective'       => $objective,
                'research_topics' => implode("\n", $topics),
                'cover_image'     => 'images/labs/' . strtolower($code) . '-cover.jpg',
                'detail_image'    => 'images/labs/' . strtolower($code) . '-detail.jpg',
            ]);

            // admin1-3 ของแต่ละห้อง (แก้ชื่อและอีเมลให้ตรงกับผู้รับผิดชอบจริง)
            for ($i = 1; $i <= 3; $i++) {
                User::updateOrCreate(['employee_id' => "{$code}-ADMIN{$i}"], [
                    'name'           => "ผู้รับผิดชอบ {$code} คนที่ {$i}",
                    'phone_internal' => '-',
                    'phone_mobile'   => '-',
                    'email'          => strtolower("admin{$i}.{$code}@example.com"),
                    'password'       => $adminSeedPassword,
                    'role'           => 'admin',
                    'lab_id'         => $lab->id,
                ]);
            }
        }
    }
}