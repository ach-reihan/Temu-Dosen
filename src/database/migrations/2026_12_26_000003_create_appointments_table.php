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
        Schema::create('appointments', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->increments('id');
            $table->unsignedInteger('schedule_id');
            $table->unsignedInteger('student_id');
            $table->unsignedSmallInteger('no_antrean');
            $table->string('topik', 150);
            $table->text('deskripsi')->nullable();
            $table->enum('status', [
                'menunggu',
                'disetujui',
                'berlangsung',
                'selesai',
                'ditolak',
                'dibatalkan',
            ])->default('menunggu');
            $table->text('catatan_dosen')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->unique(['schedule_id', 'no_antrean'], 'uq_appointments_schedule_queue');

            $table->foreign('schedule_id')
                ->references('id')
                ->on('schedules')
                ->restrictOnDelete();

            $table->foreign('student_id')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
