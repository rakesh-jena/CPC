<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCentralCommitteeMemberToLeadersTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('leaders')) {
            throw new RuntimeException('The leaders table does not exist.');
        }

        if (!Schema::hasColumn('leaders', 'central_committee_member')) {
            Schema::table('leaders', function (Blueprint $table) {
                $table->boolean('central_committee_member')->nullable();
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('leaders') && Schema::hasColumn('leaders', 'central_committee_member')) {
            Schema::table('leaders', function (Blueprint $table) {
                $table->dropColumn('central_committee_member');
            });
        }
    }
}
