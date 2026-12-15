<?php

namespace App\Console\Commands;

use App\Enums\Locale;
use App\Mail\DemoNotificationMail;
use App\Support\MailErrorClassifier;
use App\Support\NotificationRecipients;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendDemoNotification extends Command
{
    protected $signature = 'notifications:demo-mail {to : Recipient email for staging/local SMTP verification} {--locale=en : Locale (en or vi)}';

    protected $description = 'Send an environment-tagged synthetic demo email to verify SMTP, From address, and DNS alignment';

    public function handle(): int
    {
        $recipient = NotificationRecipients::sanitizeEmail((string) $this->argument('to'));
        if ($recipient === null) {
            $this->error('Invalid recipient email address.');

            return self::FAILURE;
        }

        $localeOption = strtolower((string) $this->option('locale'));
        $locale = Locale::tryFrom($localeOption);
        if ($locale === null) {
            $this->error('Locale must be either "en" or "vi".');

            return self::FAILURE;
        }

        $fromAddress = NotificationRecipients::sanitizeEmail(
            is_string(config('mail.from.address')) ? config('mail.from.address') : null,
        );
        if ($fromAddress === null) {
            $this->error('MAIL_FROM_ADDRESS is invalid or not configured (INVALID_FROM_ADDRESS).');

            return self::FAILURE;
        }

        $environment = (string) app()->environment();
        $mailer = (string) config('mail.default');

        try {
            Mail::to($recipient)->send(new DemoNotificationMail($locale, $environment));
        } catch (Throwable $error) {
            $code = MailErrorClassifier::classify($error);
            $this->error(sprintf(
                'Demo email failed in [%s] via mailer [%s]: %s',
                $environment,
                $mailer,
                $code,
            ));

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Demo email sent in [%s] via mailer [%s] from [%s] (locale: %s).',
            $environment,
            $mailer,
            $fromAddress,
            $locale->value,
        ));

        return self::SUCCESS;
    }
}
