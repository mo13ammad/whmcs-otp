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

        if (!Capsule::schema()->hasTable('mod_iransmsotp_otps')) {
            Capsule::schema()->create('mod_iransmsotp_otps', function ($table) {
                $table->increments('id');
                $table->string('phone_norm', 20)->index();
                $table->integer('client_id')->unsigned()->index();
                $table->string('otp_hash', 255);
                $table->dateTime('expires_at')->index();
                $table->integer('attempts')->default(0);
                $table->integer('send_count')->default(1);
                $table->string('ip_address', 64)->index();
                $table->string('status', 32)->index();
                $table->dateTime('created_at')->index();
                $table->dateTime('updated_at')->nullable();
            });
        }

        if (!Capsule::schema()->hasTable('mod_iransmsotp_sms_logs')) {
            Capsule::schema()->create('mod_iransmsotp_sms_logs', function ($table) {
                $table->increments('id');
                $table->string('phone_norm', 20)->index();
                $table->string('provider', 64)->index();
                $table->string('status', 32)->index();
                $table->text('message')->nullable();
                $table->text('request_payload')->nullable();
                $table->mediumText('response_raw')->nullable();
                $table->string('provider_message_id', 128)->nullable();
                $table->string('delivery_status', 64)->nullable();
                $table->dateTime('created_at')->index();
            });
        }

        if (!Capsule::schema()->hasTable('mod_iransmsotp_missing_numbers')) {
            Capsule::schema()->create('mod_iransmsotp_missing_numbers', function ($table) {
                $table->increments('id');
                $table->string('phone_norm', 20)->unique();
                $table->string('raw_phone', 64)->nullable();
                $table->string('ip_address', 64)->index();
                $table->string('user_agent', 255)->nullable();
                $table->integer('attempts')->default(1);
                $table->dateTime('last_attempt_at')->index();
                $table->dateTime('created_at')->index();
            });
        }

        foreach (Settings::defaults() as $key => $value) {
            Capsule::table('mod_iransmsotp_settings')->updateOrInsert(
                array('setting_key' => $key),
                array('setting_value' => $value)
            );
        }

        return array('status' => 'success', 'description' => 'Iran SMS OTP activated.');
    }

    public static function deactivate()
    {
        return array(
            'status' => 'success',
            'description' => 'Iran SMS OTP deactivated. Data tables are preserved for audit logs.',
        );
    }
}
