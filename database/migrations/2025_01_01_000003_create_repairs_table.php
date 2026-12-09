<?php

use Illuminate\Database\Migrations\Migration;

use Illuminate\Database\Schema\Blueprint;

use Illuminate\Support\Facades\Schema;


return new class extends Migration {

    public function up(): void

    {

        Schema::create('repairs', function (Blueprint $table) {

            $table->id();

            $table->foreignId('equipment_id')->constrained('equipment');

            $table->date('report_date');

            $table->text('issue');                       // อาการเสีย

            $table->text('action_taken')->nullable();    // การแก้ไข

            $table->string('vendor')->nullable();        // ผู้ซ่อม/บริษัท

            $table->decimal('cost', 12, 2)->nullable();

            $table->date('fixed_date')->nullable();

            $table->enum('status', ['reported', 'in_progress', 'fixed', 'unrepairable'])->default('reported');

            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

        });

    }


    public function down(): void { Schema::dropIfExists('repairs'); }

};