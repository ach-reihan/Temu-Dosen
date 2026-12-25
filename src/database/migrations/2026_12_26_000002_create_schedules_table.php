<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->engine = 'InnoDB';

            $table->increments('id');
            $table->unsignedInteger('lecturer_id');
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('lokasi', 100);
            $table->unsignedTinyInteger('durasi_menit')->default(15);
            $table->unsignedTinyInteger('kuota');
            $table->enum('status', ['aktif', 'tutup'])->default('aktif');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('lecturer_id')
                ->references('id')
                ->on('users')
                ->restrictOnDelete();
        });

        // MariaDB/MySQL mandatory table-level CHECK constraints
        if (in_array(DB::getDriverName(), ['mariadb', 'mysql'], true)) {
            DB::statement('ALTER TABLE schedules ADD CONSTRAINT chk_schedules_time_range CHECK (jam_selesai > jam_mulai)');
            DB::statement('ALTER TABLE schedules ADD CONSTRAINT chk_schedules_positive_quota_duration CHECK (durasi_menit > 0 AND kuota > 0)');
            DB::statement('ALTER TABLE schedules ADD CONSTRAINT chk_schedules_quota_fits_window CHECK ((kuota * durasi_menit) <= TIMESTAMPDIFF(MINUTE, jam_mulai, jam_selesai))');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
