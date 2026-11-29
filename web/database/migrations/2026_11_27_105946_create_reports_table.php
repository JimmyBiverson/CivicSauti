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
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->longText('title');
            $table->string('category', 80)->index();
            $table->longText('description');
            $table->char('country_code', 2)->default('UG')->index();
            $table->string('region', 120)->nullable();
            $table->date('incident_date')->nullable();
            $table->string('status', 32)->default('submitted')->index();
            $table->boolean('publication_requested')->default(false);
            $table->string('tracking_secret_hash');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
