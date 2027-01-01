<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAccountContactNamesAndCampaignQueue extends Migration
{
    public function up()
    {
        if (! Schema::hasTable('account_contact_names')) {
            Schema::create('account_contact_names', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('cloud_tenant_id')->default(0)->index();
                $table->unsignedInteger('mai_session_id')->default(0)->index();
                $table->string('phone', 32);
                $table->string('manual_name', 191)->nullable();
                $table->boolean('name_locked')->default(false);
                $table->string('campay_name', 191)->nullable();
                $table->string('saved_name', 191)->nullable();
                $table->string('wa_name', 191)->nullable();
                $table->boolean('excluded')->default(false);
                $table->string('source', 40)->nullable();
                $table->timestamps();
                $table->unique(['cloud_tenant_id', 'mai_session_id', 'phone'], 'account_contact_scope_phone');
            });
        }

        if (! Schema::hasTable('wa_announcement_deliveries')) {
            Schema::create('wa_announcement_deliveries', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('announcement_id', 64)->index();
                $table->string('phone', 32);
                $table->string('jid', 191)->nullable();
                $table->string('name', 191)->nullable();
                $table->string('kind', 16)->default('to');
                $table->string('status', 20)->default('queued')->index();
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->string('error', 255)->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();
                $table->unique(['announcement_id', 'phone', 'kind'], 'wa_announcement_delivery_unique');
            });
        }

        if (Schema::hasTable('wa_announcements')) {
            Schema::table('wa_announcements', function (Blueprint $table) {
                if (! Schema::hasColumn('wa_announcements', 'campaign_status')) {
                    $table->string('campaign_status', 24)->nullable();
                }
                if (! Schema::hasColumn('wa_announcements', 'exclude_json')) {
                    $table->text('exclude_json')->nullable();
                }
                if (! Schema::hasColumn('wa_announcements', 'campaign_note')) {
                    $table->string('campaign_note', 255)->nullable();
                }
                if (! Schema::hasColumn('wa_announcements', 'simulate')) {
                    $table->boolean('simulate')->default(false);
                }
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('wa_announcement_deliveries');
        Schema::dropIfExists('account_contact_names');
    }
}
