<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddRemovedToAccountContactNames extends Migration
{
    public function up()
    {
        if (Schema::hasTable('account_contact_names') && ! Schema::hasColumn('account_contact_names', 'removed')) {
            Schema::table('account_contact_names', function (Blueprint $table) {
                $table->boolean('removed')->default(false);
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('account_contact_names') && Schema::hasColumn('account_contact_names', 'removed')) {
            Schema::table('account_contact_names', function (Blueprint $table) {
                $table->dropColumn('removed');
            });
        }
    }
}
