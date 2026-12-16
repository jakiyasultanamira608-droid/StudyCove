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
        Schema::create('rejected_applications', function (Blueprint $table) 
        {
            $table->id();
            $table->string('full_name');
            $table->string('email');
            $table->string('phone', 11)->nullable();
            $table->string('qualification');
            $table->string('institution');
            $table->text('skills');
            $table->unsignedTinyInteger('years_experience')->default(0);
            $table->text('bio')->nullable();
            $table->string('cv_file')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamp('rejected_at')->useCurrent();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rejected_applications');
    }
};
