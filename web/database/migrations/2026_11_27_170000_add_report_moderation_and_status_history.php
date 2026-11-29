<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 32)->default('citizen')->index();
        });

        Schema::create('report_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('actor_user_id')->nullable()->index();
            $table->string('status', 32);
            $table->longText('note')->nullable();
            $table->timestamps();
            $table->index(['report_id', 'created_at']);
        });

        DB::table('reports')
            ->select(['id', 'status', 'created_at'])
            ->orderBy('id')
            ->chunkById(100, function ($reports): void {
                foreach ($reports as $report) {
                    DB::table('report_status_histories')->insert([
                        'report_id' => $report->id,
                        'actor_user_id' => null,
                        'status' => $report->status,
                        'note' => null,
                        'created_at' => $report->created_at,
                        'updated_at' => $report->created_at,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_status_histories');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropIndex(['role']);
            $table->dropColumn('role');
        });
    }
};
