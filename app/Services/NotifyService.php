<?php
namespace App\Services;

use App\Models\EmailLog;
use App\Models\LegalRequest;
use App\Models\Notification;
use App\Models\Obligation;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class NotifyService
{
    public function notifyUser(?User $user, ?LegalRequest $matter, string $title, string $message, array $options = []): void
    {
        if (!$user) return;
        Notification::create([
            'user_id' => $user->id,
            'legal_request_id' => $matter?->id,
            'title' => $title,
            'message' => strip_tags($message),
        ]);
        $this->email($matter, $user->email, $title, $message, array_merge($options, ['audience' => 'client']));
    }

    public function notifyAdmins(?LegalRequest $matter, string $title, string $message, array $options = []): void
    {
        foreach (User::where('role', 'admin')->get() as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'legal_request_id' => $matter?->id,
                'title' => $title,
                'message' => strip_tags($message),
            ]);
            $this->email($matter, $admin->email, $title, $message, array_merge($options, ['audience' => 'admin']));
        }

        $fallback = config('app.legal2u_admin_email') ?: env('LEGAL2U_ADMIN_EMAIL');
        if ($fallback && User::where('role', 'admin')->where('email', $fallback)->doesntExist()) {
            $this->email($matter, $fallback, $title, $message, array_merge($options, ['audience' => 'admin']));
        }
    }

    public function notifyNewRequestToAdmins(LegalRequest $matter): void
    {
        $body = $this->paragraphs([
            'A new '.$matter->typeLabel().' request has been submitted and requires legal department review.',
            'Please review the matter details, attachment, requested deadline and next required action.',
        ]);
        $this->notifyAdmins($matter, 'New '.$matter->typeLabel().' request requires review: '.$matter->matter_id, $body, [
            'button_label' => 'Review Request',
            'button_url' => $this->portalLoginUrl('admin', $matter),
            'event_label' => 'New Request Submitted',
        ]);
    }

    public function notifyClientInfoRequested(LegalRequest $matter, string $adminRemark, array $attachmentPaths = []): void
    {
        $body = $this->paragraphs([
            'The legal department requires additional information before this matter can proceed.',
            '<strong>Admin request / remark:</strong><br>'.nl2br(e($adminRemark)),
            'Please submit your reply and upload any supporting document, if applicable.',
        ]);
        $this->notifyUser($matter->client, $matter, 'Action required for your legal request: '.$matter->matter_id, $body, [
            'button_label' => 'Submit Additional Information',
            'button_url' => $this->portalLoginUrl('client', $matter),
            'event_label' => 'Additional Information Requested',
            'attachments' => $attachmentPaths,
        ]);
    }

    public function notifyClientReturnedInfo(LegalRequest $matter): void
    {
        $body = $this->paragraphs([
            'The client has returned the additional remark/document requested by the legal department.',
            'Please review the latest client response and continue the Contract Agreement process.',
        ]);
        $this->notifyAdmins($matter, 'Client returned additional information: '.$matter->matter_id, $body, [
            'button_label' => 'Open Request Details',
            'button_url' => $this->portalLoginUrl('admin', $matter),
            'event_label' => 'Client Response Received',
        ]);
    }

    public function notifyFinalDraftToClient(LegalRequest $matter, object $draft): void
    {
        $body = $this->paragraphs([
            'The legal department has submitted the final draft for your review.',
            'Please review the attached document and proceed with approval or rejection in the Legal2U portal.',
        ]);
        $this->notifyUser($matter->client, $matter, 'Final draft submitted for review: '.$matter->matter_id, $body, [
            'button_label' => 'Review Final Draft',
            'button_url' => $this->portalLoginUrl('client', $matter),
            'event_label' => 'Final Draft Submitted',
            'attachments' => [$draft->path],
        ]);
    }

    public function notifyFinalDraftRejectedByClient(LegalRequest $matter, string $remark): void
    {
        $body = $this->paragraphs([
            'The client has rejected the final draft submitted by the legal department.',
            '<strong>Client rejection remark:</strong><br>'.nl2br(e($remark)),
            'Please review the remark, update the clause/draft where required, and resubmit the final draft.',
        ]);
        $this->notifyAdmins($matter, 'Client rejected final draft: '.$matter->matter_id, $body, [
            'button_label' => 'Review Rejection',
            'button_url' => $this->portalLoginUrl('admin', $matter),
            'event_label' => 'Final Draft Rejected',
        ]);
    }

    public function notifyFinalDraftApprovedByClient(LegalRequest $matter): void
    {
        $body = $this->paragraphs([
            'The client has approved the final draft.',
            'Please proceed with the faircopy upload for client stamping/signature action.',
        ]);
        $this->notifyAdmins($matter, 'Client approved final draft: '.$matter->matter_id, $body, [
            'button_label' => 'Upload Faircopy',
            'button_url' => $this->portalLoginUrl('admin', $matter),
            'event_label' => 'Final Draft Approved',
        ]);
    }

    public function notifyFaircopyToClient(LegalRequest $matter, object $faircopy): void
    {
        $body = $this->paragraphs([
            'The legal department has submitted the faircopy document.',
            'Please arrange for the duly stamped document and upload it back into Legal2U once completed.',
        ]);
        $this->notifyUser($matter->client, $matter, 'Faircopy submitted - duly stamp required: '.$matter->matter_id, $body, [
            'button_label' => 'Upload Duly Stamped Document',
            'button_url' => $this->portalLoginUrl('client', $matter),
            'event_label' => 'Faircopy Submitted',
            'attachments' => [$faircopy->path],
        ]);
    }

    public function notifyDulyStampedUploaded(LegalRequest $matter, object $dulyStamp): void
    {
        $body = $this->paragraphs([
            'The client has submitted the duly stamped document.',
            'Please review the document and key in the relevant contract information for obligation tracking.',
        ]);
        $this->notifyAdmins($matter, 'Duly stamped document submitted: '.$matter->matter_id, $body, [
            'button_label' => 'Review Duly Stamp',
            'button_url' => $this->portalLoginUrl('admin', $matter),
            'event_label' => 'Duly Stamp Received',
            'attachments' => [$dulyStamp->path],
        ]);
    }

    public function notifyContractExpiryClient(LegalRequest $matter, Obligation $obligation, int $days): void
    {
        $body = $this->expiryBody($matter, $obligation, $days, true);
        $this->notifyUser($matter->client, $matter, 'Contract expiry reminder: '.$matter->matter_id, $body, [
            'button_label' => 'View Contract Details',
            'button_url' => $this->portalLoginUrl('client', $matter),
            'event_label' => 'Contract Expiry Reminder',
            'highlight_days' => $days,
        ]);
    }

    public function notifyContractExpiryAdmin(LegalRequest $matter, Obligation $obligation, int $days): void
    {
        $body = $this->expiryBody($matter, $obligation, $days, false);
        $this->notifyAdmins($matter, 'Admin reminder - contract expires in '.$days.' days: '.$matter->matter_id, $body, [
            'button_label' => 'Open Obligation Record',
            'button_url' => $this->portalLoginUrl('admin', $matter),
            'event_label' => 'Admin Expiry Reminder',
            'highlight_days' => $days,
        ]);
    }

    public function notifyContractExpired(LegalRequest $matter, Obligation $obligation): void
    {
        $body = $this->paragraphs([
            'This contract has reached its expiry date.',
            'Please submit a new Contract Agreement request if renewal or a new agreement is required.',
        ]);
        $this->notifyUser($matter->client, $matter, 'Contract expired: '.$matter->matter_id, $body, [
            'button_label' => 'Create New Request',
            'button_url' => route('client.login', ['redirect' => route('client.requests.create')]),
            'event_label' => 'Contract Expired',
        ]);
        $this->notifyAdmins($matter, 'Contract expired: '.$matter->matter_id, $body, [
            'button_label' => 'Open Matter',
            'button_url' => $this->portalLoginUrl('admin', $matter),
            'event_label' => 'Contract Expired',
        ]);
    }

    public function email(?LegalRequest $matter, string $to, string $subject, string $body, array $options = []): void
    {
        $html = $this->buildHtml($matter, $subject, $body, $options);
        $log = EmailLog::create([
            'legal_request_id' => $matter?->id,
            'recipient_email' => $to,
            'subject' => $subject,
            'body' => $html,
            'status' => 'logged',
        ]);

        if (
            !filter_var($to, FILTER_VALIDATE_EMAIL) ||
            !filter_var((string) env('LEGAL2U_EMAIL_ENABLED', false), FILTER_VALIDATE_BOOLEAN) ||
            $this->shouldSkipEmailRecipient($to)
        ) {
            return;
        }

        try {
            $driver = strtolower((string) env('LEGAL2U_EMAIL_DRIVER', 'gmail_api'));

            if ($driver === 'gmail_api') {
                $this->sendViaGmailApi($to, $subject, $html, $options);
            } else {
                $this->sendViaSmtp($to, $subject, $html, $options);
            }

            $log->update(['status' => 'sent']);
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed', 'error' => $e->getMessage()]);
            Log::error('Legal2U email failed: '.$e->getMessage());
        }
    }

    private function shouldSkipEmailRecipient(string $email): bool
    {
        $email = strtolower(trim($email));

        if (str_ends_with($email, '.test')) {
            Log::info('Legal2U skipped non-routable test email recipient: '.$email);
            return true;
        }

        $blocked = collect(explode(',', (string) env('LEGAL2U_EMAIL_SKIP_RECIPIENTS', '')))
            ->map(fn ($item) => strtolower(trim($item)))
            ->filter()
            ->values()
            ->all();

        return in_array($email, $blocked, true);
    }

    private function sendViaSmtp(string $to, string $subject, string $html, array $options = []): void
    {
        Mail::send([], [], function ($message) use ($to, $subject, $html, $options) {
            $message->to($to)->subject($subject)->html($html);

            $from = env('MAIL_FROM_ADDRESS') ?: env('GOOGLE_GMAIL_FROM');
            $fromName = env('MAIL_FROM_NAME') ?: 'Legal Department';
            if ($from) {
                $message->from($from, $fromName);
            }

            if ($replyTo = env('LEGAL2U_EMAIL_REPLY_TO')) {
                $message->replyTo($replyTo);
            }

            foreach (($options['attachments'] ?? []) as $path) {
                if (!$path || str_contains($path, '..')) continue;
                if (!Storage::disk('public')->exists($path)) continue;
                $message->attach(Storage::disk('public')->path($path), [
                    'as' => basename($path),
                ]);
            }
        });
    }

    private function sendViaGmailApi(string $to, string $subject, string $html, array $options = []): void
    {
        $accessToken = $this->gmailAccessToken();
        $raw = $this->buildGmailRawMessage($to, $subject, $html, $options);

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->post('https://gmail.googleapis.com/gmail/v1/users/me/messages/send', [
                'raw' => $raw,
            ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Gmail API send failed: '.$response->status().' '.$response->body());
        }
    }

    private function gmailAccessToken(): string
    {
        $clientId = env('GOOGLE_CLIENT_ID');
        $clientSecret = env('GOOGLE_CLIENT_SECRET');
        $refreshToken = env('GOOGLE_GMAIL_REFRESH_TOKEN');

        if (!$clientId || !$clientSecret || !$refreshToken) {
            throw new \RuntimeException('Missing Gmail API credentials. Required: GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, GOOGLE_GMAIL_REFRESH_TOKEN.');
        }

        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'refresh_token' => $refreshToken,
            'grant_type' => 'refresh_token',
        ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Gmail API token refresh failed: '.$response->status().' '.$response->body());
        }

        $token = $response->json('access_token');
        if (!$token) {
            throw new \RuntimeException('Gmail API token refresh did not return access_token.');
        }

        return $token;
    }

    private function buildGmailRawMessage(string $to, string $subject, string $html, array $options = []): string
    {
        $from = env('GOOGLE_GMAIL_FROM') ?: env('MAIL_FROM_ADDRESS');
        $fromName = env('MAIL_FROM_NAME') ?: 'Legal Department';
        if (!$from) {
            throw new \RuntimeException('Missing sender email. Set GOOGLE_GMAIL_FROM or MAIL_FROM_ADDRESS.');
        }

        $boundary = 'legal2u_'.bin2hex(random_bytes(12));
        $encodedSubject = '=?UTF-8?B?'.base64_encode($subject).'?=';
        $fromHeader = $this->mailboxHeader($from, $fromName);

        $headers = [
            'From: '.$fromHeader,
            'To: '.$to,
            'Subject: '.$encodedSubject,
            'MIME-Version: 1.0',
            'Content-Type: multipart/mixed; boundary="'.$boundary.'"',
        ];

        if ($replyTo = env('LEGAL2U_EMAIL_REPLY_TO')) {
            $headers[] = 'Reply-To: '.$replyTo;
        }

        $message = implode("\r\n", $headers)."\r\n\r\n";
        $message .= '--'.$boundary."\r\n";
        $message .= "Content-Type: text/html; charset=UTF-8\r\n";
        $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $message .= chunk_split(base64_encode($html), 76, "\r\n")."\r\n";

        foreach (($options['attachments'] ?? []) as $path) {
            if (!$path || str_contains($path, '..')) continue;
            if (!Storage::disk('public')->exists($path)) continue;

            $absolutePath = Storage::disk('public')->path($path);
            $filename = basename($path);
            $mime = mime_content_type($absolutePath) ?: 'application/octet-stream';
            $content = file_get_contents($absolutePath);

            $message .= '--'.$boundary."\r\n";
            $message .= 'Content-Type: '.$mime.'; name="'.$this->escapeHeader($filename)."\"\r\n";
            $message .= "Content-Transfer-Encoding: base64\r\n";
            $message .= 'Content-Disposition: attachment; filename="'.$this->escapeHeader($filename)."\"\r\n\r\n";
            $message .= chunk_split(base64_encode($content), 76, "\r\n")."\r\n";
        }

        $message .= '--'.$boundary."--";

        return rtrim(strtr(base64_encode($message), '+/', '-_'), '=');
    }

    private function mailboxHeader(string $email, string $name): string
    {
        $encodedName = '=?UTF-8?B?'.base64_encode($name).'?=';
        return $encodedName.' <'.$email.'>';
    }

    private function escapeHeader(string $value): string
    {
        return str_replace(['\\', '"', "\r", "\n"], ['\\\\', '\\"', '', ''], $value);
    }

    private function portalLoginUrl(string $role, LegalRequest $matter): string
    {
        $target = $role === 'admin'
            ? route('admin.matters.show', $matter)
            : route('client.requests.show', $matter);

        return $role === 'admin'
            ? route('admin.login', ['redirect' => $target])
            : route('client.login', ['redirect' => $target]);
    }

    private function paragraphs(array $paragraphs): string
    {
        return collect($paragraphs)->map(fn($p) => '<p>'.$p.'</p>')->implode('');
    }

    private function expiryBody(LegalRequest $matter, Obligation $obligation, int $days, bool $forClient): string
    {
        $intro = $forClient
            ? 'This is a formal reminder that your contract agreement is approaching its expiry date.'
            : 'Admin reminder: the following completed contract agreement is approaching expiry.';

        return $this->paragraphs([
            $intro,
            '<span style="display:block;font-size:34px;line-height:1.1;font-weight:800;color:#7c2d12;margin:10px 0;">'.$days.' days remaining</span>',
            '<strong>Matter ID:</strong> '.e($matter->matter_id).'<br>'.
            '<strong>Agreement Name:</strong> '.e($matter->agreement_name ?: $obligation->company_name).'<br>'.
            '<strong>Parties:</strong> '.e($matter->contract_parties ?: '-').'<br>'.
            '<strong>Duration:</strong> '.e($matter->agreement_duration ?: '-').'<br>'.
            '<strong>Value:</strong> RM '.e($matter->contract_value !== null ? number_format((float)$matter->contract_value, 2) : '-').'<br>'.
            '<strong>Expiry Date:</strong> '.$obligation->expiry_date->format('d/m/Y').'<br>'.
            '<strong>Other Terms:</strong> '.e($matter->other_terms ?: '-'),
            'Please review and take the necessary renewal/new request action before the expiry date.',
        ]);
    }

    private function buildHtml(?LegalRequest $matter, string $subject, string $body, array $options): string
    {
        $buttonUrl = $options['button_url'] ?? null;
        $buttonLabel = $options['button_label'] ?? 'Open Legal2U';
        $eventLabel = $options['event_label'] ?? 'Legal2U Notification';
        $matterBlock = '';

        if ($matter) {
            $audience = $options['audience'] ?? 'admin';
            $statusForEmail = $audience === 'client' ? $matter->publicStatusGroup() : $matter->statusLabel();
            $clientName = method_exists($matter, 'requesterName') ? $matter->requesterName() : (optional($matter->client)->name ?: '-');
            $matterBlock = '
                <div style="background:#f7fbff;border:1px solid #d7dee9;border-radius:14px;padding:16px;margin:18px 0;">
                    <div style="font-size:12px;text-transform:uppercase;letter-spacing:.12em;color:#0b2444;font-weight:700;margin-bottom:8px;">Matter Summary</div>
                    <div style="font-size:14px;color:#07111f;line-height:1.7;">
                        <strong>Matter ID:</strong> '.e($matter->matter_id).'<br>
                        <strong>Request Type:</strong> '.e($matter->typeLabel()).'<br>
                        <strong>Status:</strong> '.e($statusForEmail).'<br>
                        <strong>Client:</strong> '.e($clientName).'<br>
                        <strong>Deadline/Urgency:</strong> '.e($matter->deadline_urgency ?: '-').'
                    </div>
                </div>';
        }

        $buttonHtml = $buttonUrl ? '<p style="margin:26px 0 6px;"><a href="'.e($buttonUrl).'" style="background:#071a33;color:#fff;text-decoration:none;border-radius:999px;padding:13px 22px;display:inline-block;font-weight:700;">'.e($buttonLabel).'</a></p>' : '';

        return '<!doctype html><html><body style="margin:0;background:#eef3fa;font-family:Arial,Helvetica,sans-serif;color:#07111f;">
            <div style="max-width:720px;margin:0 auto;padding:28px 16px;">
                <div style="background:#ffffff;border:1px solid #d7dee9;border-radius:22px;overflow:hidden;box-shadow:0 18px 48px rgba(7,17,31,.08);">
                    <div style="background:#071a33;color:#fff;padding:22px 28px;">
                        <div style="font-size:13px;letter-spacing:.18em;text-transform:uppercase;color:#dce8f7;font-weight:700;">Legal2U</div>
                        <h1 style="margin:8px 0 0;font-size:22px;line-height:1.25;">'.e($subject).'</h1>
                    </div>
                    <div style="padding:26px 28px;">
                        <div style="font-size:12px;text-transform:uppercase;letter-spacing:.14em;color:#0b2444;font-weight:800;margin-bottom:12px;">'.e($eventLabel).'</div>
                        <div style="font-size:15px;line-height:1.7;color:#07111f;">'.$body.'</div>
                        '.$matterBlock.'
                        '.$buttonHtml.'
                        <p style="font-size:12px;line-height:1.6;color:#5c6b7d;margin-top:22px;">This is an automated Legal2U notification. Please do not reply directly to this email. Use the Legal2U portal to update this matter.</p>
                    </div>
                </div>
                <p style="text-align:center;font-size:11px;color:#5c6b7d;margin-top:18px;">© '.date('Y').' Legal2U. Legal Department Workflow System.</p>
            </div>
        </body></html>';
    }
}
