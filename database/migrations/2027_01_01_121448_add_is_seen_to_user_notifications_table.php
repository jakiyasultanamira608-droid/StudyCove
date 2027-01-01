<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seen and read are separate, like an email inbox: opening the notifications list clears the
 * bell count (seen), while each message stays highlighted until it is clicked (read).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_notifications', function (Blueprint $table) {
            $table->boolean('is_seen')->default(false)->after('is_read');
        });

        DB::table('user_notifications')->where('is_read', true)->update(['is_seen' => true]);
    }

    public function down(): void
    {
        Schema::table('user_notifications', function (Blueprint $table) {
            $table->dropColumn('is_seen');
        });
    }
};
