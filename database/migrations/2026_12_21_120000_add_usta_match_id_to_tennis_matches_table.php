<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tennis_matches', function (Blueprint $table) {
            // TennisLink's match number (e.g. 1012123285); separate from the TennisRecord external_id
            $table->unsignedBigInteger('usta_match_id')->nullable()->unique()->after('external_id');
        });
    }

    public function down(): void
    {
        Schema::table('tennis_matches', function (Blueprint $table) {
            $table->dropUnique(['usta_match_id']);
            $table->dropColumn('usta_match_id');
        });
    }
};
