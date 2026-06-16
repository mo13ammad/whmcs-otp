<?php

namespace IranSmsOtp;

class EventCatalog
{
    public static function events()
    {
        return array(
            'client_add' => array('label' => 'پس از عضویت کاربر', 'hook' => 'ClientAdd'),
            'client_login' => array('label' => 'پس از ورود کاربر', 'hook' => 'ClientLogin'),
            'client_edit' => array('label' => 'پس از ویرایش حساب کاربر', 'hook' => 'ClientEdit'),
            'client_change_password' => array('label' => 'پس از تغییر رمز عبور کاربر', 'hook' => 'ClientChangePassword'),
            'invoice_created' => array('label' => 'پس از ایجاد فاکتور', 'hook' => 'InvoiceCreated'),
            'invoice_paid' => array('label' => 'پس از پرداخت فاکتور', 'hook' => 'InvoicePaid'),
            'invoice_payment_reminder' => array('label' => 'یادآوری پرداخت فاکتور', 'hook' => 'InvoicePaymentReminder'),
            'order_paid' => array('label' => 'پس از تایید/پرداخت سفارش', 'hook' => 'OrderPaid'),
            'order_cancelled' => array('label' => 'پس از کنسل شدن سفارش', 'hook' => 'OrderCancelled'),
            'ticket_open' => array('label' => 'پس از باز شدن تیکت', 'hook' => 'TicketOpen'),
            'ticket_admin_reply' => array('label' => 'پس از پاسخ مدیر به تیکت', 'hook' => 'TicketAdminReply'),
            'ticket_user_reply' => array('label' => 'پس از پاسخ کاربر به تیکت', 'hook' => 'TicketUserReply'),
            'ticket_close' => array('label' => 'پس از بسته شدن تیکت', 'hook' => 'TicketClose'),
            'service_create' => array('label' => 'هنگام ایجاد سرویس', 'hook' => 'AfterModuleCreate'),
            'service_suspend' => array('label' => 'پس از ساسپند سرویس', 'hook' => 'AfterModuleSuspend'),
            'service_unsuspend' => array('label' => 'پس از رفع مسدودی سرویس', 'hook' => 'AfterModuleUnsuspend'),
            'service_terminate' => array('label' => 'پس از ترمینت سرویس', 'hook' => 'AfterModuleTerminate'),
            'domain_register' => array('label' => 'پس از ثبت موفق دامنه', 'hook' => 'AfterRegistrarRegistration'),
            'domain_transfer' => array('label' => 'پس از انتقال موفق دامنه', 'hook' => 'AfterRegistrarTransfer'),
            'domain_renew' => array('label' => 'پس از تمدید موفق دامنه', 'hook' => 'AfterRegistrarRenewal'),
        );
    }

    public static function defaults()
    {
        $defaults = array();
        foreach (self::events() as $key => $event) {
            $defaults[$key] = array(
                'enabled' => false,
                'send_user' => true,
                'send_admin' => false,
                'provider' => '',
                'pattern_code' => '',
                'phone_field' => 'phonenumber',
                'admin_numbers' => '',
                'user_template' => self::defaultTemplate($key),
                'admin_template' => '[' . $event['label'] . '] {client_name} {client_email}',
            );
        }
        return $defaults;
    }

    public static function defaultTemplate($key)
    {
        $templates = array(
            'client_add' => 'سلام {client_name}، عضویت شما با موفقیت ثبت شد.',
            'client_login' => 'سلام {client_name}، ورود به حساب شما در {date} انجام شد.',
            'client_edit' => 'سلام {client_name}، اطلاعات حساب شما بروزرسانی شد.',
            'client_change_password' => 'سلام {client_name}، رمز عبور حساب شما تغییر کرد.',
            'invoice_created' => 'سلام {client_name}، فاکتور #{invoice_id} به مبلغ {invoice_total} ایجاد شد.',
            'invoice_paid' => 'سلام {client_name}، پرداخت فاکتور #{invoice_id} با موفقیت ثبت شد.',
            'invoice_payment_reminder' => 'سلام {client_name}، فاکتور #{invoice_id} با مبلغ {invoice_total} در انتظار پرداخت است.',
            'order_paid' => 'سلام {client_name}، سفارش #{order_id} تایید شد.',
            'order_cancelled' => 'سلام {client_name}، سفارش #{order_id} لغو شد.',
            'ticket_open' => 'سلام {client_name}، تیکت #{ticket_id} ثبت شد.',
            'ticket_admin_reply' => 'سلام {client_name}، به تیکت #{ticket_id} پاسخ داده شد.',
            'ticket_user_reply' => 'پاسخ جدید کاربر در تیکت #{ticket_id}: {client_name}',
            'ticket_close' => 'سلام {client_name}، تیکت #{ticket_id} بسته شد.',
            'service_create' => 'سلام {client_name}، سرویس {service_id} ایجاد شد.',
            'service_suspend' => 'سلام {client_name}، سرویس {service_id} مسدود شد.',
            'service_unsuspend' => 'سلام {client_name}، سرویس {service_id} از مسدودی خارج شد.',
            'service_terminate' => 'سلام {client_name}، سرویس {service_id} حذف شد.',
            'domain_register' => 'سلام {client_name}، ثبت دامنه {domain} با موفقیت انجام شد.',
            'domain_transfer' => 'سلام {client_name}، انتقال دامنه {domain} با موفقیت انجام شد.',
            'domain_renew' => 'سلام {client_name}، تمدید دامنه {domain} با موفقیت انجام شد.',
        );

        return isset($templates[$key]) ? $templates[$key] : 'سلام {client_name}، رویداد {event} انجام شد.';
    }
}
