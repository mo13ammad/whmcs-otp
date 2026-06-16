<?php

namespace IranSmsOtp;

use WHMCS\Database\Capsule;

class Installer
{
    public static function activate()
    {
        if (!Capsule::schema()->hasTable('mod_iransmsotp_settings')) {
            Capsule::schema()->create('mod_iransmsotp_settings', function ($table) {
                $table->increments('id');
                $table->string('setting_key', 96)->unique();
                $table->text('setting_value')->nullable();
            });
        }

        if (!Capsule::schema()->hasTable('mod_iransmsotp_sms_logs')) {
            Capsule::schema()->create('mod_iransmsotp_sms_logs', function ($table) {
                $table->increments('id');
                $table->string('phone_norm', 20)->index();
                $table->string('provider', 64)->index();
                $table->string('status', 32)->index();
                $table->string('event_key', 96)->nullable()->index();
                $table->string('recipient_type', 32)->nullable()->index();
                $table->text('message')->nullable();
                $table->text('request_payload')->nullable();
                $table->mediumText('response_raw')->nullable();
                $table->string('provider_message_id', 128)->nullable();
                $table->string('delivery_status', 64)->nullable();
                $table->dateTime('created_at')->index();
            });
        } else {
            if (!Capsule::schema()->hasColumn('mod_iransmsotp_sms_logs', 'event_key')) {
                Capsule::schema()->table('mod_iransmsotp_sms_logs', function ($table) {
                    $table->string('event_key', 96)->nullable()->index();
                });
            }
            if (!Capsule::schema()->hasColumn('mod_iransmsotp_sms_logs', 'recipient_type')) {
                Capsule::schema()->table('mod_iransmsotp_sms_logs', function ($table) {
                    $table->string('recipient_type', 32)->nullable()->index();
                });
            }
        }

        if (!Capsule::schema()->hasTable('mod_iransmsotp_queue')) {
            Capsule::schema()->create('mod_iransmsotp_queue', function ($table) {
                $table->increments('id');
                $table->string('event_key', 96)->index();
                $table->string('recipient_type', 32)->index();
                $table->string('phone_norm', 20)->index();
                $table->string('provider', 64)->index();
                $table->string('pattern_code', 128)->nullable();
                $table->text('message');
                $table->mediumText('context_json')->nullable();
                $table->string('status', 32)->index();
                $table->integer('attempts')->default(0);
                $table->dateTime('created_at')->index();
                $table->dateTime('updated_at')->nullable();
            });
        }

        foreach (Settings::defaults() as $key => $value) {
            $exists = Capsule::table('mod_iransmsotp_settings')->where('setting_key', $key)->exists();
            if (!$exists) {
                Capsule::table('mod_iransmsotp_settings')->insert(array(
                    'setting_key' => $key,
                    'setting_value' => $value,
                ));
            }
        }

        return array('status' => 'success', 'description' => 'Iran WHMCS SMS module activated.');
    }

    public static function deactivate()
    {
        return array(
            'status' => 'success',
            'description' => 'Iran WHMCS SMS module deactivated. Data tables are preserved for audit logs.',
        );
    }
}
