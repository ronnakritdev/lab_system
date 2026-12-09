<?php

use Illuminate\Database\Migrations\Migration;

use Illuminate\Database\Schema\Blueprint;

use Illuminate\Support\Facades\Schema;


return new class extends Migration {

    public function up(): void

    {

        Schema::create('equipment', function (Blueprint $table) {

            $table->id();

            $table->string('asset_code', 50)->unique();          // รหัสครุภัณฑ์

            $table->string('name');                              // ชื่อเครื่องมือ

            $table->foreignId('lab_id')->constrained('labs');

            $table->foreignId('responsible_id')->nullable()->constrained('users')->nullOnDelete(); // ผู้รับผิดชอบ

            $table->string('brand')->nullable();                 // ยี่ห้อ

            $table->string('model')->nullable();                 // รุ่น

            $table->string('serial_no')->nullable();             // Serial No

            $table->string('location')->nullable();              // Location

            $table->string('image')->nullable();                 // รูปเครื่องมือ
            $table->string('image_2')->nullable();
            $table->string('image_3')->nullable();
            $table->string('image_4')->nullable();

            $table->enum('status', [

                'available', 'available_no_loan', 'reserved', 'borrowed',

                'repair', 'calibrating', 'lost', 'retired',

            ])->default('available');

            $table->text('description')->nullable();
            $table->text('note')->nullable();

            //$table->decimal('price', 12, 2)->nullable();

            $table->date('acquired_date')->nullable(); // วันที่ได้มา

            // สอบเทียบ

            $table->boolean('needs_calibration')->default(false);

            $table->unsignedSmallInteger('calibration_interval_months')->nullable();

            $table->date('last_calibration_date')->nullable();

            $table->date('next_calibration_date')->nullable();

            $table->unsignedSmallInteger('calibration_remind_days')->default(30);

            $table->date('calibration_notified_at')->nullable();

            $table->timestamps();

        });

    }


    public function down(): void { Schema::dropIfExists('equipment'); }

};