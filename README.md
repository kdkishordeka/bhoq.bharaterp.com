# bhoq.bharaterp.com

## Server credentials

Set these environment variables in the PHP web server configuration and in any scheduled PHP jobs that use them. Restart or reload the PHP workers after updating their configuration. PHP reads the server environment directly.

| Variable | Used by |
| --- | --- |
| `APP_AUTH_DB_PASSWORD` | Authentication and CRM database |
| `APP_GLOBAL_DB_PASSWORD` | Global database |
| `APP_DEMO_DB_PASSWORD` | Demo database |
| `APP_AUTH_KEY` | Encryption for stored authentication records |
| `OPENAI_API_KEY` | OpenAI requests |
| `OPENAI_LAYOUT_API_KEY` | Optional dedicated key for the layout helper. Defaults to `OPENAI_API_KEY`. |
| `WHATSAPP_ACCESS_TOKEN` | Legacy WhatsApp media downloads |
| `WHATSAPP_API_KEY` | Default WhatsApp gateway |
| `AI_EXTRACTION_API_KEY` | Invoice extraction service |
| `OPENMARKETING_API_KEY` | Default OpenMarketing integration |
| `RECURRING_CRON_SECRET` | Recurring invoice job authentication |
| `JWT_SECRET_KEY`, `APP_KEY` | Legacy application constants |
| `DULON_MYGSTCAFE_SANDBOX_CUSTOMER_ID`, `DULON_MYGSTCAFE_SANDBOX_API_ID`, `DULON_MYGSTCAFE_SANDBOX_API_SECRET` | MyGSTCafe sandbox API credentials |
| `DULON_MYGSTCAFE_SANDBOX_USERNAME`, `DULON_MYGSTCAFE_SANDBOX_PASSWORD` | MyGSTCafe sandbox GST login |
| `APP_MASTERGST_EINVOICE_PASSWORD`, `APP_MASTERGST_EINVOICE_CLIENT_SECRET` | Legacy MasterGST e-invoice login |
| `APP_MASTERGST_EWAYBILL_PASSWORD`, `APP_MASTERGST_EWAYBILL_CLIENT_SECRET` | Legacy MasterGST e-way bill login |
| `APP_MASTERGST_LOOKUP_CLIENT_SECRET`, `APP_MASTERGST_LOOKUP_AUTH_TOKEN` | Legacy MasterGST lookup |
| `APP_SYNC_TARGET_DB_HOST`, `APP_SYNC_TARGET_DB_USER`, `APP_SYNC_TARGET_DB_PASSWORD`, `APP_SYNC_TARGET_DB_NAME` | Destination for global database synchronization |

Provision fresh credentials for the deployment. When rotating `APP_AUTH_KEY`, regenerate authentication records encrypted with the previous key.
