<?php

use Illuminate\Database\Migrations\Migration;

use Illuminate\Database\Schema\Blueprint;

use Illuminate\Support\Facades\Schema;


return new class extends Migration {

    public function up(): void

    {

        Schema::create('borrowings', function (Blueprint $table) {

            $table->id();

            $table->string('borrow_no', 30)->nullable()->unique();

            $table->foreignId('equipment_id')->constrained('equipment');

            $table->foreignId('user_id')->constrained('users');

            $table->dateTime('start_at');

            $table->dateTime('end_at');

            $table->text('purpose');

            $table->enum('status', ['pending', 'approved', 'rejected', 'borrowed', 'returned', 'cancelled'])

                  ->default('pending');

            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();

            $table->dateTime('approved_at')->nullable();

            $table->text('reject_reason')->nullable();

            $table->foreignId('handed_over_by')->nullable()->constrained('users')->nullOnDelete();

            $table->dateTime('picked_up_at')->nullable();

            $table->foreignId('received_back_by')->nullable()->constrained('users')->nullOnDelete();

            $table->dateTime('returned_at')->nullable();

            $table->enum('return_condition', ['normal', 'damaged'])->nullable();

            $table->text('return_note')->nullable();

            $table->string('pdf_path')->nullable();

            $table->timestamps();

        });

    }


    public function down(): void { Schema::dropIfExists('borrowings'); }

};