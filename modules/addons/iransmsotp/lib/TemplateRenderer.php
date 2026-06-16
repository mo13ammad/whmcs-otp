<?php

namespace IranSmsOtp;

use WHMCS\Database\Capsule;

class TemplateRenderer
{
    public static function render($template, array $context)
    {
        $tags = self::tags($context);
        return str_replace(array_keys($tags), array_values($tags), (string) $template);
    }

    public static function tags(array $context)
    {
        $client = self::client($context);
        $invoice = self::invoice($context);
        $service = self::service($context);
        $domain = self::domain($context);
        $ticket = self::ticket($context);

        return array(
            '{event}' => isset($context['event']) ? $context['event'] : '',
            '{date}' => date('Y-m-d H:i:s'),
            '{client_id}' => self::value($client, 'id'),
            '{client_name}' => trim(self::value($client, 'firstname') . ' ' . self::value($client, 'lastname')),
            '{client_firstname}' => self::value($client, 'firstname'),
            '{client_lastname}' => self::value($client, 'lastname'),
            '{client_email}' => self::value($client, 'email'),
            '{client_phone}' => self::value($client, 'phonenumber'),
            '{client_company}' => self::value($client, 'companyname'),
            '{client_city}' => self::value($client, 'city'),
            '{client_state}' => self::value($client, 'state'),
            '{client_country}' => self::value($client, 'country'),
            '{invoice_id}' => self::value($invoice, 'id'),
            '{invoice_total}' => self::value($invoice, 'total'),
            '{invoice_status}' => self::value($invoice, 'status'),
            '{invoice_duedate}' => self::value($invoice, 'duedate'),
            '{service_id}' => self::value($service, 'id'),
            '{service_domain}' => self::value($service, 'domain'),
            '{service_status}' => self::value($service, 'domainstatus'),
            '{domain_id}' => self::value($domain, 'id'),
            '{domain}' => self::value($domain, 'domain'),
            '{domain_status}' => self::value($domain, 'status'),
            '{ticket_id}' => self::value($ticket, 'id'),
            '{ticket_tid}' => self::value($ticket, 'tid'),
            '{ticket_title}' => self::value($ticket, 'title'),
        );
    }

    public static function clientPhone(array $context, $field)
    {
        $client = self::client($context);
        if (!$client) {
            return '';
        }

        if ($field === 'phonenumber' || $field === '') {
            return Phone::normalize($client->phonenumber);
        }

        if (strpos($field, 'customfield:') === 0) {
            $fieldId = (int) substr($field, 12);
            $value = Capsule::table('tblcustomfieldsvalues')
                ->where('fieldid', $fieldId)
                ->where('relid', $client->id)
                ->value('value');
            return Phone::normalize($value);
        }

        return Phone::normalize(isset($client->{$field}) ? $client->{$field} : '');
    }

    public static function client(array $context)
    {
        $clientId = self::contextId($context, array('userid', 'clientid', 'client_id', 'user_id'));
        if (!$clientId && isset($context['invoiceid'])) {
            $clientId = Capsule::table('tblinvoices')->where('id', (int) $context['invoiceid'])->value('userid');
        }
        if (!$clientId && isset($context['serviceid'])) {
            $clientId = Capsule::table('tblhosting')->where('id', (int) $context['serviceid'])->value('userid');
        }
        if (!$clientId && isset($context['domainid'])) {
            $clientId = Capsule::table('tbldomains')->where('id', (int) $context['domainid'])->value('userid');
        }
        if (!$clientId && isset($context['ticketid'])) {
            $clientId = Capsule::table('tbltickets')->where('id', (int) $context['ticketid'])->value('userid');
        }
        return $clientId ? Capsule::table('tblclients')->where('id', (int) $clientId)->first() : null;
    }

    private static function invoice(array $context)
    {
        $id = self::contextId($context, array('invoiceid', 'invoice_id'));
        return $id ? Capsule::table('tblinvoices')->where('id', (int) $id)->first() : null;
    }

    private static function service(array $context)
    {
        $id = self::contextId($context, array('serviceid', 'service_id', 'id'));
        return $id ? Capsule::table('tblhosting')->where('id', (int) $id)->first() : null;
    }

    private static function domain(array $context)
    {
        $id = self::contextId($context, array('domainid', 'domain_id'));
        return $id ? Capsule::table('tbldomains')->where('id', (int) $id)->first() : null;
    }

    private static function ticket(array $context)
    {
        $id = self::contextId($context, array('ticketid', 'ticket_id'));
        return $id ? Capsule::table('tbltickets')->where('id', (int) $id)->first() : null;
    }

    private static function contextId(array $context, array $keys)
    {
        foreach ($keys as $key) {
            if (isset($context[$key]) && (int) $context[$key] > 0) {
                return (int) $context[$key];
            }
        }
        return 0;
    }

    private static function value($row, $key)
    {
        return $row && isset($row->{$key}) ? (string) $row->{$key} : '';
    }
}
