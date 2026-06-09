<?php
namespace App\Services;

use App\Models\EmailLog;
use App\Models\LegalRequest;
use App\Models\Notification;
use App\Models\Obligation;
use App\Models\User;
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
        $this->email($matter, $user->email, $title, $message, $options);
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
            $this->email($matter, $admin->email, $title, $message, $options);
        }

        $fallback = config('app.legal2u_admin_email') ?: env('LEGAL2U_ADMIN_EMAIL');
        if ($fallback && User::where('role', 'admin')->where('email', $fallback)->doesntExist()) {
            $this->email($matter, $fallback, $title, $message, $options);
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

        if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var((string) env('LEGAL2U_EMAIL_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        try {
            Mail::send([], [], function ($message) use ($to, $subject, $html, $options) {
                $message->to($to)->subject($subject)->html($html);

                foreach (($options['attachments'] ?? []) as $path) {
                    if (!$path || str_contains($path, '..')) continue;
                    if (!Storage::disk('public')->exists($path)) continue;
                    $message->attach(Storage::disk('public')->path($path), [
                        'as' => basename($path),
                    ]);
                }
            });
            $log->update(['status' => 'sent']);
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed', 'error' => $e->getMessage()]);
            Log::error('Legal2U email failed: '.$e->getMessage());
        }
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
            $matterBlock = '
                <div style="background:#f8f4ec;border:1px solid #e9dfcf;border-radius:14px;padding:16px;margin:18px 0;">
                    <div style="font-size:12px;text-transform:uppercase;letter-spacing:.12em;color:#8a6a2f;font-weight:700;margin-bottom:8px;">Matter Summary</div>
                    <div style="font-size:14px;color:#2b2522;line-height:1.7;">
                        <strong>Matter ID:</strong> '.e($matter->matter_id).'<br>
                        <strong>Request Type:</strong> '.e($matter->typeLabel()).'<br>
                        <strong>Status:</strong> '.e($matter->statusLabel()).'<br>
                        <strong>Client:</strong> '.e(optional($matter->client)->name ?: '-').'<br>
                        <strong>Deadline/Urgency:</strong> '.e($matter->deadline_urgency ?: '-').'
                    </div>
                </div>';
        }

        $buttonHtml = $buttonUrl ? '<p style="margin:26px 0 6px;"><a href="'.e($buttonUrl).'" style="background:#2b1f1f;color:#fff;text-decoration:none;border-radius:999px;padding:13px 22px;display:inline-block;font-weight:700;">'.e($buttonLabel).'</a></p>' : '';

        return '<!doctype html><html><body style="margin:0;background:#f3efe7;font-family:Arial,Helvetica,sans-serif;color:#2b2522;">
            <div style="max-width:720px;margin:0 auto;padding:28px 16px;">
                <div style="background:#ffffff;border:1px solid #e5ddd1;border-radius:22px;overflow:hidden;box-shadow:0 18px 48px rgba(43,31,31,.08);">
                    <div style="background:#2b1f1f;color:#fff;padding:22px 28px;">
                        <div style="font-size:13px;letter-spacing:.18em;text-transform:uppercase;color:#d6b36a;font-weight:700;">Legal2U</div>
                        <h1 style="margin:8px 0 0;font-size:22px;line-height:1.25;">'.e($subject).'</h1>
                    </div>
                    <div style="padding:26px 28px;">
                        <div style="font-size:12px;text-transform:uppercase;letter-spacing:.14em;color:#9b7a35;font-weight:800;margin-bottom:12px;">'.e($eventLabel).'</div>
                        <div style="font-size:15px;line-height:1.7;color:#2b2522;">'.$body.'</div>
                        '.$matterBlock.'
                        '.$buttonHtml.'
                        <p style="font-size:12px;line-height:1.6;color:#7b7068;margin-top:22px;">This is an automated Legal2U notification. Please do not reply directly to this email. Use the Legal2U portal to update this matter.</p>
                    </div>
                </div>
                <p style="text-align:center;font-size:11px;color:#8c8177;margin-top:18px;">© '.date('Y').' Legal2U. Legal Department Workflow System.</p>
            </div>
        </body></html>';
    }
}
