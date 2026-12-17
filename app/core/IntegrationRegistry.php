<?php

class IntegrationRegistry {

    const APPS_TABLE = tableName::T_INTEGRATION_APPS;
    const CONNECTIONS_TABLE = tableName::T_INTEGRATION_CONNECTIONS;
    const WEBHOOKS_TABLE = tableName::T_INTEGRATION_WEBHOOKS;
    const SYNC_LOGS_TABLE = tableName::T_INTEGRATION_SYNC_LOGS;
    const FIELD_MAPS_TABLE = tableName::T_INTEGRATION_FIELD_MAPS;
    const EVENTS_TABLE = tableName::T_INTEGRATION_EVENTS;
    const SECRETS_TABLE = tableName::T_INTEGRATION_SECRETS;

    public static function catalog() {
        return [
            [
                "CODE" => "RAZORPAY",
                "NAME" => "Razorpay",
                "CATEGORY" => "PAYMENTS",
                "PRIORITY" => 1,
                "ICON" => "/assets/img/icons/razorpay.svg",
                "DESCRIPTION" => "Collect invoice payments using UPI, cards, netbanking and payment links.",
                "FEATURES" => "Payment links, QR/UPI, webhook payment capture, refunds, settlements, auto receipt voucher",
                "IMPLEMENTATION_STATUS" => "PARTIAL"
            ],
            [
                "CODE" => "WHATSAPP_CLOUD",
                "NAME" => "WhatsApp Business Cloud API",
                "CATEGORY" => "COMMUNICATION",
                "PRIORITY" => 2,
                "ICON" => "/assets/img/icons/sms-icon-01.svg",
                "DESCRIPTION" => "Send invoices, reminders, order updates, OTPs and receive customer replies.",
                "FEATURES" => "Template manager, webhook inbox, document sending, reminders, opt-in tracking",
                "IMPLEMENTATION_STATUS" => "PARTIAL"
            ],
            [
                "CODE" => "OPENMARKETING",
                "NAME" => "OpenMarketing WhatsApp Gateway",
                "CATEGORY" => "COMMUNICATION",
                "PRIORITY" => 3,
                "ICON" => "/assets/img/icons/sms-icon-01.svg",
                "DESCRIPTION" => "Send ERP messages, templates, documents and reminders through the OpenMarketing gateway.",
                "FEATURES" => "Template sends, document links, connection test and shared sender configuration",
                "IMPLEMENTATION_STATUS" => "COMPLETE"
            ],
            [
                "CODE" => "SMS",
                "NAME" => "SMS Gateway",
                "CATEGORY" => "COMMUNICATION",
                "PRIORITY" => 3,
                "ICON" => "/assets/img/icons/sms-icon-01.svg",
                "DESCRIPTION" => "Send invoice alerts, payment reminders, OTP messages and service updates through an SMS provider.",
                "FEATURES" => "Provider config, templates, outbox, send logs, delivery webhook capture",
                "IMPLEMENTATION_STATUS" => "PARTIAL"
            ],
            [
                "CODE" => "GOOGLE_SHEETS",
                "NAME" => "Google Sheets",
                "CATEGORY" => "PRODUCTIVITY",
                "PRIORITY" => 4,
                "ICON" => "/assets/img/icons/xls.svg",
                "DESCRIPTION" => "Import/export customers, products, stock and reports through Sheets.",
                "FEATURES" => "Report export, scheduled sheet refresh, import mapping, lead capture",
                "IMPLEMENTATION_STATUS" => "PARTIAL"
            ],
            [
                "CODE" => "GMAIL",
                "NAME" => "Gmail",
                "CATEGORY" => "EMAIL",
                "PRIORITY" => 7,
                "ICON" => "/assets/img/icons/google-icon.svg",
                "DESCRIPTION" => "Send documents from user mail and attach customer conversations to timelines.",
                "FEATURES" => "Send invoice, sync customer mail, convert email to lead/task/ticket",
                "IMPLEMENTATION_STATUS" => "PARTIAL"
            ],
            [
                "CODE" => "OUTLOOK",
                "NAME" => "Outlook / Microsoft 365",
                "CATEGORY" => "EMAIL",
                "PRIORITY" => 8,
                "ICON" => "/assets/img/icons/envelope.svg",
                "DESCRIPTION" => "Connect Microsoft mail, calendar, contacts and meeting workflows.",
                "FEATURES" => "Mail send/sync, calendar activity, customer timeline, meeting creation",
                "IMPLEMENTATION_STATUS" => "PARTIAL"
            ],
            [
                "CODE" => "BANK_FEEDS",
                "NAME" => "Bank Feeds",
                "CATEGORY" => "BANKING",
                "PRIORITY" => 9,
                "ICON" => "/assets/img/icons/wallet.svg",
                "DESCRIPTION" => "Import statements and auto-match receipts, payments and settlements.",
                "FEATURES" => "CSV import, auto matching, bank reconciliation, missing voucher detection",
                "IMPLEMENTATION_STATUS" => "PARTIAL"
            ],
        ];
    }
}
