<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('labs', function (Blueprint $table) {

            $table->id();

            $table->string('code', 10)->unique();

            $table->string('name');

            $table->string('slug')->unique();

            $table->string('location')->nullable();

            $table->text('objective')->nullable();

            $table->text('research_topics')->nullable();   // 1 บรรทัด = 1 หัวข้อ

            $table->string('cover_image')->nullable();      // รูปหน้าแรก

            $table->string('detail_image')->nullable();     // รูปหน้ารายละเอียดห้อง

            $table->timestamps();

        });


        Schema::table('users', function (Blueprint $table) {

            $table->foreignId('lab_id')->nullable()->after('role')

                  ->constrained('labs')->nullOnDelete();    // admin สังกัดห้องไหน

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void

    {

        Schema::table('users', fn (Blueprint $t) => $t->dropConstrainedForeignId('lab_id'));

        Schema::dropIfExists('labs');

    }
};
