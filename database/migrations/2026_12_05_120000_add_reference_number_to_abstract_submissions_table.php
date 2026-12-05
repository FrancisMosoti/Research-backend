<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('abstract_submissions', function (Blueprint $table) {
            $table->string('reference_number', 8)->nullable()->unique();
        });

        DB::table('abstract_submissions')
            ->select('id')
            ->orderBy('id')
            ->each(function (object $submission): void {
                do {
                    $referenceNumber = Str::upper(Str::random(8));
                } while (DB::table('abstract_submissions')
                    ->where('reference_number', $referenceNumber)
                    ->exists());

                DB::table('abstract_submissions')
                    ->where('id', $submission->id)
                    ->update(['reference_number' => $referenceNumber]);
            });
    }

    public function down(): void
    {
        Schema::table('abstract_submissions', function (Blueprint $table) {
            $table->dropUnique('abstract_submissions_reference_number_unique');
            $table->dropColumn('reference_number');
        });
    }
};
