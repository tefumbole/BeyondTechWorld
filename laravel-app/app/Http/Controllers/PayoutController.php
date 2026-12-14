<?php

namespace App\Http\Controllers;

use App\CampayPaymentInvite;
use App\CampayPayout;
use App\CampayPayoutLink;
use App\CampayPayoutRequest;
use App\Customer;
use App\Services\CampayPayoutService;
use App\Services\Cloud\CloudTenantContext;
use App\Services\MobileMoneyHolderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PayoutController extends Controller
{
    public function index(Request $request)
    {
        $this->guard();
        $this->collapseDuplicatePending($this->tenantId());
        $this->refreshDisbursed();
        $tenantId = $this->tenantId();
        $pending = $this->requests($tenantId)->where('status', 'pending')->orderByDesc('id')->limit(40)->get();
        $totals = $this->totals($pending->pluck('id')->all());
        $open = null;
        $lines = collect();
        $requestId = (int) $request->get('request');
        if ($requestId) {
            $open = $this->requests($tenantId)->where('id', $requestId)->first();
            if ($open) {
                $lines = CampayPayout::where('request_id', $open->id)->orderBy('id')->get();
                $this->fillMomoNames($lines);
            }
        }
        $making = $request->get('new') === '1';
        $q = '';
        $people = collect();
        $requests = $this->listedRequests($tenantId);

        return view('payout.index', compact('pending', 'totals', 'open', 'lines', 'making', 'q', 'people', 'requests'));
    }

    public function search(Request $request)
    {
        $this->guard();
        $q = trim((string) $request->get('q', ''));
        if ($q === '') {
            return response()->json(['people' => []]);
        }

        return response()->json(['people' => $this->directory($q)]);
    }

    public function lookup(Request $request)
    {
        $this->guard();

        return response()->json($this->campayHolder($request->get('phone')));
    }

    public function direct(Request $request)
    {
        $this->guard();
        $blocked = $this->stepUp($request);
        if ($blocked) {
            return $blocked;
        }
        $note = trim((string) $request->input('note', ''));
        if ($note === '') {
            $note = 'Payout';
        }
        $lines = $this->collectLines($request);
        if (isset($lines['error'])) {
            return redirect()->route('payout.index', ['new' => 1])->with('not_permitted', $lines['error']);
        }
        if ($deny = $this->blockedMoney($note, $lines['lines'], route('payout.index', ['new' => 1]))) {
            return $deny;
        }
        @set_time_limit(90);
        foreach ($lines['lines'] as $index => $line) {
            $lines['lines'][$index] = $this->stampCampayName($line);
        }
        $batch = new CampayPayoutRequest();
        $batch->cloud_tenant_id = $this->tenantId();
        $batch->requester_name = Auth::user() ? (string) Auth::user()->name : 'Payout';
        if (Auth::user() && method_exists(Auth::user(), 'whatsappPhone') && \Illuminate\Support\Facades\Schema::hasColumn('campay_payout_requests', 'requester_phone')) {
            $own = preg_replace('/\D/', '', (string) Auth::user()->whatsappPhone());
            if ($own !== '') {
                $batch->requester_phone = $own;
            }
        }
        $batch->note = substr($note, 0, 180);
        $batch->status = 'pending';
        $batch->save();
        $rows = [];
        foreach ($lines['lines'] as $line) {
            $rows[] = CampayPayout::create([
                'user_id' => Auth::id(),
                'customer_id' => $line['customer_id'],
                'request_id' => $batch->id,
                'person_name' => substr($line['person_name'], 0, 191),
                'phone' => $line['phone'],
                'amount' => $line['amount'],
                'currency' => 'XAF',
                'note' => $batch->note,
                'momo_name' => $line['momo_name'] !== '' ? substr($line['momo_name'], 0, 180) : null,
                'momo_checked' => $line['momo_name'] !== '' ? 1 : 0,
                'external_reference' => 'po-'.date('YmdHis').'-'.$batch->id.'-'.substr(md5(uniqid('', true)), 0, 8),
                'status' => 'pending',
            ]);
        }
        $noticeLines = [];
        foreach ($rows as $line) {
            $noticeLines[] = ['person_name' => $line->person_name, 'amount' => $line->amount];
            $this->sendSubmitted($line->phone, $line->person_name, $line->amount, $batch->note, $this->reviewUrl($batch->id), (string) $batch->requester_name);
        }
        $this->tellRequesterSubmitted((string) $batch->requester_phone, (string) $batch->requester_name, $batch->note, $noticeLines, $this->reviewUrl($batch->id));

        return $this->sendRows($batch, $rows);
    }

    public function drop(Request $request)
    {
        $this->guard();
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('ids', [])))));
        if ($request->filled('id')) {
            $ids[] = (int) $request->input('id');
        }
        $ids = array_values(array_unique(array_filter($ids)));
        if (count($ids) < 1) {
            return back()->with('not_permitted', 'Select the failed payments to delete.');
        }
        $rows = CampayPayout::whereIn('id', $ids)->where('status', 'failed')->get();
        $deleted = 0;
        $batches = [];
        foreach ($rows as $row) {
            if ($row->request_id && ! $this->requests($this->tenantId())->where('id', $row->request_id)->exists()) {
                continue;
            }
            if ($row->request_id) {
                $batches[$row->request_id] = true;
            }
            $row->delete();
            $deleted++;
        }
        foreach (array_keys($batches) as $requestId) {
            $batch = CampayPayoutRequest::find($requestId);
            if ($batch) {
                $this->closeBatch($batch);
            }
        }

        return back()->with('message', $deleted.' failed '.($deleted === 1 ? 'payment' : 'payments').' deleted. A retry will not send '.($deleted === 1 ? 'it' : 'them').'.');
    }

    public function deletePending(Request $request)
    {
        $this->guard();
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('ids', [])))));
        if (count($ids) < 1) {
            return redirect()->route('payout.index')->with('not_permitted', 'Select the pending payouts to delete.');
        }
        $batches = $this->requests($this->tenantId())->whereIn('id', $ids)->get();
        $deleted = 0;
        $skipped = 0;
        foreach ($batches as $batch) {
            $paid = CampayPayout::where('request_id', $batch->id)->where('status', 'paid')->count();
            $inflight = CampayPayout::where('request_id', $batch->id)
                ->where('status', 'pending')
                ->whereNotNull('campay_reference')
                ->where('campay_reference', '!=', '')
                ->count();
            if ($paid > 0 || $inflight > 0) {
                $skipped++;
                continue;
            }
            CampayPayout::where('request_id', $batch->id)->delete();
            $batch->delete();
            $deleted++;
        }
        if ($deleted < 1) {
            $reason = $skipped > 0
                ? 'A payout that already paid someone, or is still with Campay, was left in place.'
                : 'Those payouts could not be deleted.';

            return redirect()->route('payout.index')->with('not_permitted', $reason);
        }
        $message = $deleted.' '.($deleted === 1 ? 'payout' : 'payouts').' deleted.';
        if ($skipped > 0) {
            $message .= ' '.$skipped.' already paid '.($skipped === 1 ? 'was' : 'were').' left in place.';
        }

        return redirect()->route('payout.index')->with('message', $message);
    }

    public function approveMany(Request $request)
    {
        $this->guard();
        $blocked = $this->stepUp($request);
        if ($blocked) {
            return $blocked;
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('ids', [])))));
        if (count($ids) < 1) {
            return redirect()->route('payout.index')->with('not_permitted', 'Select the payments to approve and pay.');
        }
        $paid = 0;
        $failed = 0;
        $skipped = 0;
        foreach ($ids as $id) {
            $batch = $this->requests($this->tenantId())->where('id', $id)->first();
            if (! $batch) {
                $skipped++;
                continue;
            }
            $rows = CampayPayout::where('request_id', $batch->id)->whereIn('status', ['pending', 'failed'])->orderBy('id')->get();
            if ($rows->count() < 1) {
                $skipped++;
                continue;
            }
            $result = $this->payLines($this->prepareUnpaid($rows));
            $this->closeBatch($batch);
            $paid += (int) $result['paid'] + (int) $result['waiting'];
            $failed += (int) $result['failed'];
            $skipped += (int) $result['skipped'];
        }
        $message = $paid.' '.($paid === 1 ? 'payment was' : 'payments were').' sent.';
        if ($failed > 0) {
            $message .= ' '.$failed.' could not be sent.';
        }
        if ($skipped > 0) {
            $message .= ' '.$skipped.' '.($skipped === 1 ? 'was' : 'were').' left out.';
        }

        return redirect()->route('payout.index')->with($failed && ! $paid ? 'not_permitted' : 'message', $message);
    }

    public function requestLink(Request $request)
    {
        $this->guard();
        $reviewId = (int) $request->get('review');
        if ($reviewId) {
            return redirect()->route('payout.index', ['request' => $reviewId]);
        }

        return redirect()->route('payout.index');
    }

    public function live()
    {
        $this->guard();
        $this->refreshDisbursed();
        $requests = $this->listedRequests($this->tenantId());
        $batches = [];
        $pending = false;
        foreach ($requests as $batch) {
            $state = $this->requestState($batch);
            if ($state['waiting']) {
                $pending = true;
            }
            $batches[] = [
                'id' => (int) $batch->id,
                'status' => $state['label'],
                'tone' => $state['tone'],
            ];
        }
        $lines = [];
        foreach (CampayPayout::orderByDesc('id')->limit(30)->get(['id', 'status']) as $row) {
            $lines[] = [
                'id' => (int) $row->id,
                'status' => $row->status === 'paid' ? 'Paid' : ($row->status === 'pending' ? 'Pending' : ($row->status === 'rejected' ? 'Rejected' : 'Not paid')),
                'tone' => $row->status === 'paid' ? 'ok' : ($row->status === 'pending' ? 'wait' : 'no'),
            ];
        }

        return response()->json([
            'pending' => $pending,
            'batches' => $batches,
            'lines' => $lines,
        ]);
    }

    public function revise(Request $request)
    {
        $this->guard();
        $action = (string) $request->input('action');
        if ($action === '' || $action === 'approve') {
            $blocked = $this->stepUp($request);
            if ($blocked) {
                return $blocked;
            }
        }
        $batch = $this->requests($this->tenantId())->where('id', (int) $request->input('id'))->first();
        if (! $batch) {
            abort(404);
        }
        $action = (string) $request->input('action');
        $back = redirect()->route('payout.index', ['request' => $batch->id]);
        $editable = CampayPayout::where('request_id', $batch->id)->whereIn('status', ['pending', 'failed'])->exists();
        if ($action === 'reject') {
            if ($batch->status !== 'pending') {
                return $back->with('not_permitted', 'This request can no longer be changed.');
            }
        } elseif (! $editable) {
            return $back->with('not_permitted', 'This request can no longer be changed.');
        }
        if ($request->input('action') === 'reject') {
            $reason = trim((string) $request->input('reason', ''));
            if ($reason === '') {
                return $back->with('not_permitted', 'Enter a reason for the rejection.');
            }
            if (function_exists('mb_strlen') && mb_strlen($reason) > 500) {
                return $back->with('not_permitted', 'Keep the reason under 500 characters.');
            }
            $reason = function_exists('mb_substr') ? mb_substr($reason, 0, 500) : substr($reason, 0, 500);
            CampayPayout::where('request_id', $batch->id)->where('status', 'pending')->update([
                'status' => 'rejected',
                'error' => $reason,
            ]);
            $this->closeBatch($batch);
            $sent = $this->notifyRejected($batch, $reason);
            $message = 'Request rejected.';
            if ($sent > 0) {
                $message .= ' '.$sent.' '.($sent === 1 ? 'person was' : 'people were').' told, including the reason.';
            } else {
                $message .= ' No WhatsApp number was found, so the message was not sent.';
            }

            return redirect()->route('payout.index')->with('message', $message);
        }
        if ($request->input('action') === 'approve') {
            $rows = CampayPayout::where('request_id', $batch->id)->whereIn('status', ['pending', 'failed'])->orderBy('id')->get();
            if ($rows->count() < 1) {
                return redirect()->route('payout.index')->with('not_permitted', 'There is no one left to pay.');
            }

            return $this->sendRows($batch, $this->prepareUnpaid($rows), route('payout.index'));
        }
        $amounts = (array) $request->input('amounts', []);
        if ($request->input('action') === 'save') {
            $saved = $this->savePendingAmounts($batch, $amounts);
            if ($saved !== true) {
                return $back->with('not_permitted', $saved);
            }

            return $back->with('message', 'Amounts saved.');
        }
        if ($request->input('action') === 'delete') {
            $removeIds = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('remove_ids', [])))));
            if (count($removeIds) < 1) {
                return $back->with('not_permitted', 'Select the people to delete.');
            }
            foreach ($removeIds as $id) {
                unset($amounts[$id]);
            }
            $saved = $this->savePendingAmounts($batch, $amounts);
            if ($saved !== true) {
                return $back->with('not_permitted', $saved);
            }
            $deleted = CampayPayout::where('request_id', $batch->id)->whereIn('id', $removeIds)->whereIn('status', ['pending', 'failed'])->delete();
            $this->closeBatch($batch);

            return $back->with('message', $deleted.' '.($deleted === 1 ? 'person' : 'people').' deleted.');
        }
        $saved = $this->savePendingAmounts($batch, $amounts);
        if ($saved !== true) {
            return $back->with('not_permitted', $saved);
        }
        $rows = CampayPayout::where('request_id', $batch->id)->whereIn('status', ['pending', 'failed'])->orderBy('id')->get();
        if ($rows->count() < 1) {
            return $back->with('not_permitted', 'There is no one left to pay.');
        }

        return $this->sendRows($batch, $this->prepareUnpaid($rows), route('payout.index', ['request' => $batch->id]));
    }

    public function massPayout(Request $request, $id)
    {
        $this->guard();
        $blocked = $this->stepUp($request);
        if ($blocked) {
            return $blocked;
        }
        $batch = $this->requests($this->tenantId())->where('id', (int) $id)->first();
        if (! $batch) {
            abort(404);
        }
        $lines = CampayPayout::where('request_id', $batch->id)
            ->whereIn('status', ['pending', 'failed'])
            ->orderBy('id')
            ->get();
        if ($lines->count() < 1) {
            return redirect()->route('payout.index')->with('not_permitted', 'There is no one left to pay.');
        }

        return $this->sendRows($batch, $this->prepareUnpaid($lines), route('payout.index', ['request' => $batch->id]));
    }

    public function resend(Request $request)
    {
        $this->guard();
        $kind = (string) $request->input('kind');
        $id = (int) $request->input('id');
        if ($kind === 'invite') {
            $row = $this->inviteRow($id);
            $url = $this->requestUrl();
            $count = 0;
            foreach ((array) $row->people as $line) {
                if (empty($line['phone']) || empty($line['name'])) {
                    continue;
                }
                $this->sendInvite($line['phone'], $line['name'], (string) $row->reason, $url);
                $count++;
            }
            $row->sent_at = now();
            $row->save();

            return redirect()->route('payout.index')->with('message', 'Resent to '.$count.' '.($count === 1 ? 'person' : 'people').'.');
        }
        if ($kind === 'submitted') {
            $batch = $this->requests($this->tenantId())->where('id', $id)->first();
            if (! $batch) {
                abort(404);
            }
            $count = 0;
            $noticeLines = [];
            $requesterDigits = preg_replace('/\D/', '', $this->requesterPhone($batch));
            foreach ($batch->lines as $line) {
                $payeeDigits = preg_replace('/\D/', '', (string) $line->phone);
                if ($requesterDigits === '' || $payeeDigits !== $requesterDigits) {
                    $this->sendSubmitted($line->phone, $this->systemName($line), $line->amount, $batch->note, $this->reviewUrl($batch->id), (string) $batch->requester_name);
                }
                $noticeLines[] = ['person_name' => $this->systemName($line), 'amount' => $line->amount];
                $count++;
            }
            $this->tellRequesterSubmitted($this->requesterPhone($batch), (string) $batch->requester_name, $batch->note, $noticeLines, $this->reviewUrl($batch->id));

            return redirect()->route('payout.index')->with('message', 'Resent to '.$count.' '.($count === 1 ? 'person' : 'people').'.');
        }

        return redirect()->route('payout.index')->with('not_permitted', 'That request could not be sent again.');
    }

    public function invite(Request $request)
    {
        $this->guard();
        $reason = trim((string) $request->input('reason', ''));
        $people = $this->invitePeople($request);
        if (isset($people['error'])) {
            return back()->with('not_permitted', $people['error']);
        }
        if ($deny = $this->blockedMoney($reason, $people['lines'], url()->previous())) {
            return $deny;
        }
        $url = $this->requestUrl();
        $invite = new CampayPaymentInvite();
        $invite->cloud_tenant_id = $this->tenantId();
        $invite->reason = $reason !== '' ? substr($reason, 0, 191) : null;
        $invite->people = $people['lines'];
        $invite->sent_at = now();
        $invite->save();
        $sent = 0;
        foreach ($people['lines'] as $line) {
            $this->sendInvite($line['phone'], $line['name'], $reason, $url);
            $sent++;
        }

        return redirect()->route('payout.index')->with('message', 'Sent to '.$sent.' '.($sent === 1 ? 'person' : 'people').'.');
    }

    public function pay(Request $request)
    {
        $this->guard();
        $blocked = $this->stepUp($request);
        if ($blocked) {
            return $blocked;
        }
        $open = $this->requests($this->tenantId())->where('id', (int) $request->input('request_id'))->first();
        if (! $open) {
            abort(404);
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('lines', [])))));
        if (count($ids) < 1 || count($ids) > 40) {
            return redirect()->route('payout.index', ['request' => $open->id])->with('not_permitted', 'Select the people to pay.');
        }
        $rows = CampayPayout::where('request_id', $open->id)->whereIn('id', $ids)->whereIn('status', ['pending', 'failed'])->get();
        if ($rows->count() !== count($ids)) {
            return redirect()->route('payout.index', ['request' => $open->id])->with('not_permitted', 'One of those payments is no longer waiting.');
        }
        $amounts = (array) $request->input('amounts', []);
        foreach ($rows as $row) {
            $amount = isset($amounts[$row->id]) ? (int) $amounts[$row->id] : 0;
            if ($amount < 100 || $amount > 1000000) {
                return redirect()->route('payout.index', ['request' => $open->id])->with('not_permitted', 'Each amount must be from 100 to 1,000,000 XAF.');
            }
            $row->amount = $amount;
            if ($open->note) {
                $row->note = $open->note;
            }
            $row->user_id = Auth::id();
            $row->save();
        }

        return $this->sendRows($open, $this->prepareUnpaid($rows));
    }

    protected function prepareUnpaid($rows)
    {
        $service = app(CampayPayoutService::class);
        $ready = [];
        foreach ($rows as $row) {
            $state = $this->confirmExisting($service, $row);
            if ($state === 'paid' || $state === 'pending') {
                continue;
            }
            $row->campay_reference = null;
            $row->status = 'pending';
            $row->error = null;
            $row->save();
            $ready[] = $row;
        }

        return collect($ready);
    }

    protected function blockedMoney($note, array $lines, $back)
    {
        $bits = [$note];
        $user = Auth::user();
        if ($user) {
            $bits[] = $user->name;
            $bits[] = $user->username;
            $bits[] = $user->email;
        }
        foreach ($lines as $line) {
            $phone = '';
            if (is_array($line)) {
                $bits[] = isset($line['person_name']) ? $line['person_name'] : '';
                $bits[] = isset($line['name']) ? $line['name'] : '';
                $bits[] = isset($line['note']) ? $line['note'] : '';
                $phone = isset($line['phone']) ? $line['phone'] : '';
            } elseif (is_object($line)) {
                $phone = isset($line->phone) ? $line->phone : '';
            }
            if (\App\Support\BlockedParty::refusesMoney([
                $phone,
                isset($line['person_name']) ? $line['person_name'] : (isset($line['name']) ? $line['name'] : ''),
                isset($line['momo_name']) ? $line['momo_name'] : '',
                isset($line['note']) ? $line['note'] : '',
            ])) {
                return redirect()->to($back)->with('not_permitted', 'That account is blocked. Nothing was paid.');
            }
        }
        if (! \App\Support\BlockedParty::matches($bits)) {
            return null;
        }

        return redirect()->to($back)->with('not_permitted', 'That name is blocked.');
    }

    protected function sendRows(CampayPayoutRequest $open, $rows, $returnTo = null)
    {
        $names = [];
        foreach ($rows as $row) {
            $names[] = [
                'name' => $row->person_name,
                'phone' => $row->phone,
                'momo_name' => $row->momo_name,
                'note' => $row->note,
            ];
        }
        if ($deny = $this->blockedMoney(trim($open->requester_name.' '.$open->note), $names, $returnTo ?: route('payout.index'))) {
            return $deny;
        }
        $result = $this->payLines($rows);
        $this->closeBatch($open);

        return redirect()->to($returnTo ?: route('payout.index', ['request' => $open->id]))->with(
            'message',
            $this->payMessage($result)
        );
    }

    protected function payLines($rows)
    {
        @set_time_limit(180);
        $service = app(CampayPayoutService::class);
        $paid = 0;
        $failed = 0;
        $skipped = 0;
        $waiting = 0;
        $total = 0;
        $seen = [];
        $ready = [];
        foreach ($rows as $line) {
            if (\App\Support\BlockedParty::refusesMoney([$line->person_name, $line->phone, $line->momo_name, $line->note])) {
                $line->status = 'failed';
                $line->error = 'That account is blocked. Nothing was paid.';
                $line->save();
                $failed++;
                continue;
            }
            $phone = $service->momoNumber($line->phone);
            if (! $phone || isset($seen[$phone]) || $this->alreadyPaid($phone, $line)) {
                $skipped++;
                continue;
            }
            $seen[$phone] = true;
            $existing = $this->confirmExisting($service, $line);
            if ($existing === 'paid') {
                $paid++;
                $total += (int) $line->amount;
                continue;
            }
            if ($existing === 'pending') {
                $waiting++;
                continue;
            }
            if ($existing === 'failed') {
                $failed++;
                continue;
            }
            if ($existing === false && $line->campay_reference) {
                $waiting++;
                continue;
            }
            $line->phone = $phone;
            $line->external_reference = 'po-'.date('YmdHis').'-'.$line->id.'-'.substr(md5(uniqid('', true)), 0, 8);
            $line->status = 'pending';
            $line->error = null;
            $line->campay_reference = null;
            $line->save();
            $ready[] = $line;
        }
        if ($ready) {
            $service->send($ready);
        }
        foreach ($ready as $line) {
            $line->refresh();
            if ($line->status === 'paid') {
                $paid++;
                $total += (int) $line->amount;
                $this->sendPaid($line->phone, $this->systemName($line), $line->amount, $line->note, $this->requesterName($line), $line);
            } elseif ($line->status === 'pending' && $line->campay_reference) {
                $waiting++;
            } else {
                $failed++;
            }
        }

        return [
            'paid' => $paid,
            'waiting' => $waiting,
            'failed' => $failed,
            'skipped' => $skipped,
            'total' => $total,
        ];
    }

    protected function payMessage(array $result)
    {
        $parts = [$result['paid'].' paid ('.number_format($result['total'], 0, '.', ' ').' XAF).'];
        if (! empty($result['waiting'])) {
            $parts[] = $result['waiting'].' waiting for the phone.';
        }
        $parts[] = $result['failed'].' not paid.';
        $parts[] = $result['skipped'].' not sent again.';

        return implode(' ', $parts);
    }

    protected function savePendingAmounts(CampayPayoutRequest $batch, array $amounts)
    {
        $pending = CampayPayout::where('request_id', $batch->id)->whereIn('status', ['pending', 'failed'])->get();
        foreach ($pending as $line) {
            if (! array_key_exists($line->id, $amounts)) {
                continue;
            }
            $amount = (int) $amounts[$line->id];
            if ($amount < 100 || $amount > 1000000) {
                return 'Each amount must be from 100 to 1,000,000 XAF.';
            }
            $line->amount = $amount;
            if ($batch->note) {
                $line->note = $batch->note;
            }
            $line->user_id = Auth::id();
            $line->save();
        }

        return true;
    }

    protected function closeBatch(CampayPayoutRequest $batch)
    {
        $left = CampayPayout::where('request_id', $batch->id)->where('status', 'pending')->count();
        if ($left > 0) {
            return;
        }
        $paid = CampayPayout::where('request_id', $batch->id)->where('status', 'paid')->count();
        $rejected = CampayPayout::where('request_id', $batch->id)->where('status', 'rejected')->count();
        $total = CampayPayout::where('request_id', $batch->id)->count();
        if ($paid > 0) {
            $batch->status = 'done';
        } elseif ($total === 0 || $rejected === $total) {
            $batch->status = 'rejected';
        } else {
            $failed = CampayPayout::where('request_id', $batch->id)->where('status', 'failed')->count();
            $batch->status = ($failed === $total) ? 'failed' : 'done';
        }
        $batch->save();
    }

    public function retry(Request $request)
    {
        $this->guard();
        $blocked = $this->stepUp($request);
        if ($blocked) {
            return $blocked;
        }
        if ($request->filled('request_id')) {
            $batch = $this->requests($this->tenantId())->where('id', (int) $request->input('request_id'))->first();
            if (! $batch) {
                abort(404);
            }
            $rows = CampayPayout::where('request_id', $batch->id)->where('status', 'failed')->orderBy('id')->get();
        } else {
            $row = $this->retryRow((int) $request->input('id'));
            $rows = collect([$row]);
            $batch = $row->request_id ? CampayPayoutRequest::find($row->request_id) : null;
        }
        $service = app(CampayPayoutService::class);
        foreach ($rows as $row) {
            $state = $this->confirmExisting($service, $row);
            if ($state === 'paid' || $state === 'pending') {
                continue;
            }
            $row->campay_reference = null;
            $row->status = 'failed';
            $row->save();
        }
        $result = $this->payLines($rows);
        if ($batch) {
            $this->closeBatch($batch);
        }

        return redirect()->back()->with('message', $this->payMessage($result));
    }

    protected function retryRow($id)
    {
        $row = CampayPayout::find($id);
        if (! $row) {
            abort(404);
        }
        if ($row->request_id && ! $this->requests($this->tenantId())->where('id', $row->request_id)->exists()) {
            abort(404);
        }
        if ($row->status === 'paid') {
            abort(404);
        }

        return $row;
    }

    protected function alreadyPaid($phone, CampayPayout $line)
    {
        if (! $line->request_id) {
            return CampayPayout::where('phone', $phone)
                ->where('id', '!=', $line->id)
                ->where('status', 'paid')
                ->where('created_at', '>=', now()->subHours(12))
                ->exists();
        }

        return CampayPayout::where('phone', $phone)
            ->where('id', '!=', $line->id)
            ->where('request_id', $line->request_id)
            ->where('status', 'paid')
            ->exists();
    }

    protected function confirmExisting(CampayPayoutService $service, CampayPayout $row, $notify = false)
    {
        if (! $row->campay_reference) {
            return false;
        }
        $body = $service->transaction($row->campay_reference);
        $http = is_array($body) ? (int) (isset($body['_http']) ? $body['_http'] : 0) : 0;
        if (! is_array($body) || $http !== 200) {
            return false;
        }
        $status = strtoupper((string) (isset($body['status']) ? $body['status'] : ''));
            if ($status === 'SUCCESSFUL' && $service->payoutDelivered($body, (int) $row->amount)) {
            $alreadyPaid = $row->status === 'paid';
            $row->status = 'paid';
            $row->error = null;
            $row->save();
            if (! $alreadyPaid) {
                $this->sendPaid($row->phone, $this->systemName($row), $row->amount, $row->note, $this->requesterName($row), $row);
            }

            return 'paid';
        }
        if ($status === 'SUCCESSFUL' || $status === 'PENDING') {
            $row->status = 'pending';
            $row->error = 'Campay has not confirmed this number received the money.';
            $row->save();

            return 'pending';
        }
        if (in_array($status, ['FAILED', 'CANCELLED', 'CANCELED', 'REJECTED', 'EXPIRED'], true)) {
            $row->status = 'failed';
            $row->error = $service->payerFailure(isset($body['reason']) ? $body['reason'] : $status, $row->amount);
            $row->save();
            if ($row->request_id) {
                $batch = CampayPayoutRequest::find($row->request_id);
                if ($batch && $batch->status === 'done') {
                    $batch->status = 'pending';
                    $batch->save();
                }
            }

            return 'failed';
        }

        return false;
    }

    protected function collectLines(Request $request)
    {
        $service = app(CampayPayoutService::class);
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('customer_id', [])))));
        $amounts = (array) $request->input('amount', []);
        $lines = [];
        $seen = [];
        if ($ids) {
            $customers = Customer::whereIn('id', $ids)->get(['id', 'name', 'phone_number']);
            if ($customers->count() !== count($ids)) {
                return ['error' => 'One of the selected people is not on this list.'];
            }
            foreach ($customers as $customer) {
                $phone = $service->momoNumber($customer->phone_number);
                $amount = isset($amounts[$customer->id]) ? (int) $amounts[$customer->id] : 0;
                if (! $phone) {
                    return ['error' => $customer->name.' does not have an MTN or Orange Cameroon number.'];
                }
                if ($amount < 100 || $amount > 1000000) {
                    return ['error' => 'Enter an amount from 100 to 1,000,000 XAF for '.$customer->name.'.'];
                }
                $seen[$phone] = true;
                $lines[] = [
                    'customer_id' => $customer->id,
                    'person_name' => (string) $customer->name,
                    'phone' => $phone,
                    'amount' => $amount,
                    'momo_name' => $this->postedName($request, 'customer_momo', $customer->id),
                ];
            }
        }
        $userIds = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('user_id', [])))));
        $userAmounts = (array) $request->input('user_amount', []);
        if ($userIds) {
            $users = \App\User::whereIn('id', $userIds)->get(['id', 'name', 'phone', 'additional_phone']);
            if ($users->count() !== count($userIds)) {
                return ['error' => 'One of the selected people is not on this list.'];
            }
            foreach ($users as $user) {
                $phone = $service->momoNumber($user->whatsappPhone());
                $amount = isset($userAmounts[$user->id]) ? (int) $userAmounts[$user->id] : 0;
                if (! $phone) {
                    return ['error' => $user->name.' does not have an MTN or Orange Cameroon number.'];
                }
                if (isset($seen[$phone])) {
                    return ['error' => 'That number is already on the list.'];
                }
                if ($amount < 100 || $amount > 1000000) {
                    return ['error' => 'Enter an amount from 100 to 1,000,000 XAF for '.$user->name.'.'];
                }
                $seen[$phone] = true;
                $lines[] = [
                    'customer_id' => null,
                    'person_name' => (string) $user->name,
                    'phone' => $phone,
                    'amount' => $amount,
                    'momo_name' => $this->postedName($request, 'user_momo', $user->id),
                ];
            }
        }
        $extraPhones = (array) $request->input('extra_phone', []);
        $extraAmounts = (array) $request->input('extra_amount', []);
        $extraNames = (array) $request->input('extra_momo', []);
        foreach ($extraPhones as $index => $rawPhone) {
            $rawPhone = trim((string) $rawPhone);
            if ($rawPhone === '') {
                continue;
            }
            $phone = $service->momoNumber($rawPhone);
            if (! $phone) {
                return ['error' => $rawPhone.' is not an MTN or Orange Cameroon number.'];
            }
            if (isset($seen[$phone])) {
                return ['error' => 'That number is already on the list.'];
            }
            $amount = isset($extraAmounts[$index]) ? (int) $extraAmounts[$index] : 0;
            if ($amount < 100 || $amount > 1000000) {
                return ['error' => 'Enter an amount from 100 to 1,000,000 XAF for '.$phone.'.'];
            }
            $seen[$phone] = true;
            $name = isset($extraNames[$index]) ? trim((string) $extraNames[$index]) : '';
            $lines[] = [
                'customer_id' => null,
                'person_name' => $name !== '' ? $name : $phone,
                'phone' => $phone,
                'amount' => $amount,
                'momo_name' => $name,
            ];
        }
        if (count($lines) < 1 || count($lines) > 40) {
            return ['error' => 'Choose between 1 and 40 people.'];
        }

        return ['lines' => $lines];
    }

    protected function postedName(Request $request, $key, $id)
    {
        $bag = (array) $request->input($key, []);

        return isset($bag[$id]) ? trim((string) $bag[$id]) : '';
    }

    protected function customers($q)
    {
        $query = Customer::query()->where('phone_number', '!=', '')->orderBy('name');
        if ($q !== '') {
            $like = '%'.$q.'%';
            $query->where(function ($rows) use ($like) {
                $rows->where('name', 'like', $like)->orWhere('phone_number', 'like', $like);
            });
        }

        return $query->limit(80)->get(['id', 'name', 'phone_number']);
    }

    public function publicOpen()
    {
        $link = CampayPayoutLink::orderBy('id')->first();
        if (! $link) {
            $link = new CampayPayoutLink();
            $link->token = bin2hex(random_bytes(20));
            $link->save();
        }
        $token = $link->token;

        return view('payout.public', compact('token'));
    }

    public function publicForm(Request $request, $token)
    {
        $this->link($token);

        return view('payout.public', compact('token'));
    }

    public function publicSearch(Request $request, $token)
    {
        $link = $this->link($token);
        $q = trim((string) $request->get('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['people' => []]);
        }

        return response()->json(['people' => $this->searchPeople($link, $q)]);
    }

    public function publicLookup(Request $request, $token)
    {
        $this->link($token);

        return response()->json($this->campayHolder($request->get('phone')));
    }

    public function publicStore(Request $request, $token)
    {
        $link = $this->link($token);
        $requester = trim((string) $request->input('requester_name', ''));
        $note = trim((string) $request->input('note', ''));
        if (\App\Support\BlockedParty::matches([$requester, $note])) {
            return back()->withInput()->with('not_permitted', 'That name is blocked.');
        }
        $requesterPhoneRaw = trim((string) $request->input('requester_phone', ''));
        $service = app(CampayPayoutService::class);
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('customer_id', [])))));
        $amounts = (array) $request->input('amount', []);
        $lines = [];
        $seen = [];
        if ($ids) {
            $customers = app(CloudTenantContext::class)->withoutIsolation(function () use ($ids, $link) {
                $query = Customer::whereIn('id', $ids);
                if ($link->cloud_tenant_id) {
                    $query->where('cloud_tenant_id', $link->cloud_tenant_id);
                }

                return $query->get(['id', 'name', 'phone_number']);
            });
            if ($customers->count() !== count($ids)) {
                return back()->withInput()->with('not_permitted', 'One of the selected people is not on this list.');
            }
            foreach ($customers as $customer) {
                $phone = $service->momoNumber($customer->phone_number);
                $amount = isset($amounts[$customer->id]) ? (int) $amounts[$customer->id] : 0;
                if (! $phone) {
                    return back()->withInput()->with('not_permitted', $customer->name.' does not have an MTN or Orange Cameroon number.');
                }
                if ($amount < 100 || $amount > 1000000) {
                    return back()->withInput()->with('not_permitted', 'Enter an amount from 100 to 1,000,000 XAF for '.$customer->name.'.');
                }
                $seen[$phone] = true;
                $lines[] = [
                    'customer_id' => $customer->id,
                    'person_name' => (string) $customer->name,
                    'phone' => $phone,
                    'amount' => $amount,
                    'momo_name' => $this->postedName($request, 'customer_momo', $customer->id),
                ];
            }
        }
        $userIds = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('user_id', [])))));
        $userAmounts = (array) $request->input('user_amount', []);
        if ($userIds) {
            $users = \App\User::whereIn('id', $userIds)->get(['id', 'name', 'phone', 'additional_phone']);
            if ($users->count() !== count($userIds)) {
                return back()->withInput()->with('not_permitted', 'One of the selected people is not on this list.');
            }
            foreach ($users as $user) {
                $phone = $service->momoNumber($user->whatsappPhone());
                $amount = isset($userAmounts[$user->id]) ? (int) $userAmounts[$user->id] : 0;
                if (! $phone) {
                    return back()->withInput()->with('not_permitted', $user->name.' does not have an MTN or Orange Cameroon number.');
                }
                if (isset($seen[$phone])) {
                    return back()->withInput()->with('not_permitted', 'That number is already on the list.');
                }
                if ($amount < 100 || $amount > 1000000) {
                    return back()->withInput()->with('not_permitted', 'Enter an amount from 100 to 1,000,000 XAF for '.$user->name.'.');
                }
                $seen[$phone] = true;
                $lines[] = [
                    'customer_id' => null,
                    'person_name' => (string) $user->name,
                    'phone' => $phone,
                    'amount' => $amount,
                    'momo_name' => $this->postedName($request, 'user_momo', $user->id),
                ];
            }
        }
        $extraPhones = (array) $request->input('extra_phone', []);
        $extraAmounts = (array) $request->input('extra_amount', []);
        foreach ($extraPhones as $index => $rawPhone) {
            $rawPhone = trim((string) $rawPhone);
            if ($rawPhone === '') {
                continue;
            }
            $phone = $service->momoNumber($rawPhone);
            if (! $phone) {
                return back()->withInput()->with('not_permitted', $rawPhone.' is not an MTN or Orange Cameroon number.');
            }
            if (isset($seen[$phone])) {
                return back()->withInput()->with('not_permitted', 'That number is already on the list.');
            }
            $amount = isset($extraAmounts[$index]) ? (int) $extraAmounts[$index] : 0;
            if ($amount < 100 || $amount > 1000000) {
                return back()->withInput()->with('not_permitted', 'Enter an amount from 100 to 1,000,000 XAF for '.$phone.'.');
            }
            $seen[$phone] = true;
            $lines[] = [
                'customer_id' => null,
                'person_name' => $phone,
                'phone' => $phone,
                'amount' => $amount,
                'momo_name' => '',
            ];
        }
        if (count($lines) < 1 || count($lines) > 40) {
            return back()->withInput()->with('not_permitted', 'Choose between 1 and 40 people.');
        }
        if ($requesterPhoneRaw === '') {
            return back()->withInput()->with('not_permitted', "Enter the requestor's WhatsApp number.");
        }
        try {
            $requesterPhone = \App\Support\WhatsAppPhone::normalize($requesterPhoneRaw);
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('not_permitted', "Enter the requestor's WhatsApp number.");
        }
        @set_time_limit(90);
        foreach ($lines as $index => $line) {
            $lines[$index] = $this->stampCampayName($line);
        }
        if ($requester === '') {
            $holder = $this->campayHolder($requesterPhone);
            if (! empty($holder['ok']) && trim((string) $holder['name']) !== '') {
                $requester = trim((string) $holder['name']);
            }
        }
        if ($requester === '') {
            $requester = 'Requestor';
        }
        if (strlen($requester) > 80) {
            $requester = substr($requester, 0, 80);
        }
        $parts = [];
        foreach ($lines as $line) {
            $parts[] = $line['phone'].'|'.(int) $line['amount'];
        }
        if ($this->recentDuplicate($link->cloud_tenant_id, $requester, $note, $parts)) {
            return redirect()->route('payout.request.form', ['token' => $token])->with('message', 'This request is already waiting for approval.');
        }
        $lockKey = 'payout-request:'.md5((string) $link->cloud_tenant_id.'|'.$this->requestKey($requester, $note, $parts));
        if (! \Illuminate\Support\Facades\Cache::add($lockKey, 1, now()->addMinutes(2))) {
            return redirect()->route('payout.request.form', ['token' => $token])->with('message', 'This request is already waiting for approval.');
        }

        $batch = new CampayPayoutRequest();
        $batch->cloud_tenant_id = $link->cloud_tenant_id;
        $batch->requester_name = $requester;
        if (\Illuminate\Support\Facades\Schema::hasColumn('campay_payout_requests', 'requester_phone')) {
            $batch->requester_phone = $requesterPhone;
        }
        $batch->note = $note !== '' ? substr($note, 0, 180) : null;
        $batch->status = 'pending';
        $batch->save();
        foreach ($lines as $line) {
            CampayPayout::create([
                'customer_id' => $line['customer_id'],
                'request_id' => $batch->id,
                'person_name' => substr($line['person_name'], 0, 191),
                'phone' => $line['phone'],
                'amount' => $line['amount'],
                'currency' => 'XAF',
                'note' => $batch->note ?: 'Payout',
                'momo_name' => $line['momo_name'] !== '' ? substr($line['momo_name'], 0, 180) : null,
                'momo_checked' => $line['momo_name'] !== '' ? 1 : 0,
                'external_reference' => 'po-'.date('YmdHis').'-'.$batch->id.'-'.substr(md5(uniqid('', true)), 0, 8),
                'status' => 'pending',
            ]);
        }

        $reviewUrl = $this->reviewUrl($batch->id);
        $requesterDigits = preg_replace('/\D/', '', (string) $requesterPhone);
        foreach ($lines as $line) {
            $payeeDigits = preg_replace('/\D/', '', (string) $line['phone']);
            if ($requesterDigits !== '' && $payeeDigits === $requesterDigits) {
                continue;
            }
            $this->sendSubmitted($line['phone'], $line['person_name'], $line['amount'], $batch->note, $reviewUrl, $requester);
        }
        $this->tellRequesterSubmitted($requesterPhone, $requester, $batch->note, $lines, $reviewUrl);

        return redirect()->route('payout.request.form', ['token' => $token])->with('message', 'Sent. The payment is waiting for approval.');
    }

    protected function requestUrl()
    {
        $tenantId = $this->tenantId();
        $query = CampayPayoutLink::query();
        if ($tenantId) {
            $query->where('cloud_tenant_id', $tenantId);
        } else {
            $query->whereNull('cloud_tenant_id');
        }
        $link = $query->first();
        if (! $link) {
            $link = new CampayPayoutLink();
            $link->token = bin2hex(random_bytes(20));
            $link->cloud_tenant_id = $tenantId;
            $link->save();
        }

        return route('payout.request.form', ['token' => $link->token]);
    }

    protected function invitePeople(Request $request)
    {
        $lines = [];
        $seen = [];
        $phones = (array) $request->input('extra_phone', []);
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('customer_id', [])))));
        if ($ids) {
            foreach (Customer::whereIn('id', $ids)->get(['id', 'phone_number']) as $customer) {
                $phones[] = $customer->phone_number;
            }
        }
        $userIds = array_values(array_unique(array_filter(array_map('intval', (array) $request->input('user_id', [])))));
        if ($userIds) {
            foreach (\App\User::whereIn('id', $userIds)->get(['id', 'phone', 'additional_phone']) as $user) {
                $phones[] = $user->whatsappPhone();
            }
        }
        @set_time_limit(90);
        foreach ($phones as $raw) {
            $holder = $this->campayHolder($raw);
            if (empty($holder['ok']) || $holder['phone'] === '' || isset($seen[$holder['phone']])) {
                continue;
            }
            $seen[$holder['phone']] = true;
            $lines[] = [
                'name' => $holder['name'] !== '' ? $holder['name'] : $holder['phone'],
                'phone' => $holder['phone'],
            ];
        }
        if (count($lines) < 1) {
            return ['error' => 'Choose at least one person.'];
        }
        if (count($lines) > 40) {
            return ['error' => 'Choose up to 40 people.'];
        }

        return ['lines' => $lines];
    }

    protected function systemName(CampayPayout $row)
    {
        $momo = trim((string) $row->momo_name);
        if ($momo !== '') {
            return $momo;
        }
        $name = trim((string) $row->person_name);

        return $name !== '' ? $name : 'Client';
    }

    protected function campayHolder($phone)
    {
        $service = app(CampayPayoutService::class);
        $number = $service->momoNumber($phone);
        if (! $number) {
            return ['ok' => false, 'error' => 'Not an MTN or Orange Cameroon number.', 'phone' => '', 'name' => '', 'operator' => ''];
        }
        $hit = app(MobileMoneyHolderService::class)->lookup($number, false);
        $name = '';
        if (is_array($hit) && isset($hit['source']) && $hit['source'] === 'campay' && ! empty($hit['name'])) {
            $name = trim((string) $hit['name']);
        }

        return [
            'ok' => true,
            'error' => '',
            'phone' => $number,
            'name' => $name,
            'operator' => $service->operatorName($number),
            'source' => $name !== '' ? 'campay' : null,
        ];
    }

    protected function stampCampayName(array $line)
    {
        $holder = $this->campayHolder(isset($line['phone']) ? $line['phone'] : '');
        if (! empty($holder['ok']) && $holder['name'] !== '') {
            $line['person_name'] = $holder['name'];
            $line['momo_name'] = $holder['name'];
        } else {
            $line['person_name'] = isset($line['phone']) ? $line['phone'] : '';
            $line['momo_name'] = '';
        }

        return $line;
    }

    protected function moneyText($amount)
    {
        return number_format((float) $amount, 0, '.', ' ');
    }

    protected function sendInvite($phone, $name, $reason, $url)
    {
        $reason = trim((string) $reason);
        app(\App\Services\ClientNoticeService::class)->send($phone, $this->inviteText($name, $reason, $url), false);
    }

    protected function sendSubmitted($phone, $name, $amount, $reason, $url, $requester = '')
    {
        $reason = trim((string) $reason);
        $requester = trim((string) $requester);
        app(\App\Services\ClientNoticeService::class)->send($phone, $this->submittedText($name, $amount, $reason, $url, null, $requester), false);
    }

    protected function sendPaid($phone, $name, $amount, $reason, $requester = '', CampayPayout $line = null)
    {
        $reason = trim((string) $reason);
        if (strcasecmp($reason, 'Payout') === 0) {
            $reason = '';
        }
        $this->sendPaidInvoice($phone, $name, $amount, $reason, $requester, $line);
        if ($line) {
            $this->tellRequesterPaid($line);
        }
    }

    /**
     * The person who was paid receives the same invoice a client gets after an awaiting payment.
     */
    protected function sendPaidInvoice($phone, $name, $amount, $reason, $requester, CampayPayout $line = null)
    {
        $reference = $line ? trim((string) $line->external_reference) : '';
        if ($reference === '' && $line) {
            $reference = trim((string) $line->campay_reference);
        }
        if ($reference === '') {
            $reference = $line ? 'payout-'.$line->id : 'payout';
        }
        $approverId = $line && $line->user_id ? (int) $line->user_id : (Auth::check() ? (int) Auth::id() : 0);
        $approvedBy = '';
        if ($approverId) {
            $approver = \App\User::find($approverId);
            $approvedBy = $approver ? trim((string) $approver->name) : '';
        }
        try {
            app(\App\Services\MomoMiniReceipt::class)->send([
                'front' => true,
                'party' => 'RECEIVER',
                'description' => 'Withdrawal',
                'title' => 'Payment Confirmation',
                'phone' => $phone,
                'client_phone' => $phone,
                'name' => $name,
                'amount' => $amount,
                'reason' => $reason,
                'reference' => $reference,
                'date' => $line && $line->updated_at ? $line->updated_at : now(),
                'method' => 'Mobile Money',
                'requested_by' => $requester,
                'created_by' => $requester !== '' ? $requester : $approvedBy,
                'approved_by' => $approvedBy,
                'approver_id' => $approverId,
            ]);
        } catch (\Throwable $e) {
            \Log::warning('Payout invoice failed: '.$e->getMessage());
            app(\App\Services\ClientNoticeService::class)->send($phone, $this->paidText($name, $amount, $reason, $requester), false);
        }
    }

    protected function tellRequesterSubmitted($phone, $name, $reason, array $lines, $url = '')
    {
        $phone = preg_replace('/\D/', '', (string) $phone);
        if ($phone === '' || count($lines) < 1) {
            return;
        }
        $name = trim((string) $name);
        if ($name === '' || strcasecmp($name, 'Payout') === 0) {
            $name = 'Requestor';
        }
        $text = $this->requesterSubmittedText($name, $reason, $lines, $url);
        app(\App\Services\ClientNoticeService::class)->send($phone, $text, false);
        $this->copyToSignedInPhone($phone, $text);
    }

    protected function copyToSignedInPhone($already, $text)
    {
        if (! Auth::check() || ! method_exists(Auth::user(), 'whatsappPhone')) {
            return;
        }
        $own = preg_replace('/\D/', '', (string) Auth::user()->whatsappPhone());
        $already = preg_replace('/\D/', '', (string) $already);
        if ($own === '' || $own === $already) {
            return;
        }
        app(\App\Services\ClientNoticeService::class)->send($own, $text, false);
    }

    protected function requesterSubmittedText($name, $reason, array $lines, $url = '')
    {
        $msg = \App\Support\WhatsAppMessage::statusBlock('📨', 'Request received');
        $msg .= 'Dear *'.$name.'*,'."\n\n";
        $msg .= "Your payment request has been received and is waiting for approval.\n";
        $total = 0;
        foreach ($lines as $line) {
            $total += (int) $line['amount'];
            $who = isset($line['person_name']) ? trim((string) $line['person_name']) : '';
            $msg .= "\n".\App\Support\WhatsAppMessage::bullet($who !== '' ? $who : 'Payment', $this->moneyText($line['amount']).' XAF');
        }
        $msg .= "\n".\App\Support\WhatsAppMessage::bullet('Total', $this->moneyText($total).' XAF');
        $reason = trim((string) $reason);
        if ($reason !== '') {
            $msg .= "\n".\App\Support\WhatsAppMessage::bullet('Note', $reason);
        }
        $msg .= $this->requestOpenLink($url);
        $msg .= \App\Support\WhatsAppMessage::footer();

        return $msg;
    }

    protected function tellRequesterPaid(CampayPayout $line)
    {
        if (! $line->request_id) {
            return;
        }
        $batch = CampayPayoutRequest::find($line->request_id);
        if (! $batch) {
            return;
        }
        $phone = preg_replace('/\D/', '', $this->requesterPhone($batch));
        $payee = preg_replace('/\D/', '', (string) $line->phone);
        if ($phone === '' || ($payee !== '' && $payee === $phone)) {
            return;
        }
        $name = trim((string) $batch->requester_name);
        if ($name === '' || strcasecmp($name, 'Payout') === 0) {
            $name = 'Requestor';
        }
        $text = $this->requesterPaidText($name, $this->systemName($line), $line->amount, $line->note, $this->reviewUrl($batch->id));
        app(\App\Services\ClientNoticeService::class)->send($phone, $text, false);
        $this->copyToSignedInPhone($phone, $text);
    }

    protected function requesterPaidText($name, $paidTo, $amount, $reason, $url = '')
    {
        $msg = \App\Support\WhatsAppMessage::statusBlock('✅', 'Payment made');
        $msg .= 'Dear *'.$name.'*,'."\n\n";
        $msg .= "The payment you requested has been sent.\n";
        $msg .= "\n".\App\Support\WhatsAppMessage::bullet('Paid to', $paidTo);
        $msg .= "\n".\App\Support\WhatsAppMessage::bullet('Amount', $this->moneyText($amount).' XAF');
        $reason = trim((string) $reason);
        if ($reason !== '' && strcasecmp($reason, 'Payout') !== 0) {
            $msg .= "\n".\App\Support\WhatsAppMessage::bullet('Note', $reason);
        }
        $msg .= $this->requestOpenLink($url);
        $msg .= \App\Support\WhatsAppMessage::footer();

        return $msg;
    }

    protected function notifyPaid($name, $amount, $reason, $requester = '')
    {
        $admin = \App\Support\TwilioAdminCopy::PHONE;
        app(\App\Services\ClientNoticeService::class)->send($admin, $this->paidAdminText($name, $amount, $reason, $requester));
    }

    protected function notifyRejected(CampayPayoutRequest $batch, $reason)
    {
        $phones = [];
        $requesterPhone = $this->requesterPhone($batch);
        if ($requesterPhone !== '') {
            $phones[$requesterPhone] = trim((string) $batch->requester_name) !== '' ? trim((string) $batch->requester_name) : 'Client';
        }
        if ($phones === []) {
            foreach (CampayPayout::where('request_id', $batch->id)->orderBy('id')->get() as $line) {
                $phone = preg_replace('/\D/', '', (string) $line->phone);
                if ($phone !== '' && ! isset($phones[$phone])) {
                    $phones[$phone] = $this->systemName($line);
                }
            }
        }
        $sent = 0;
        foreach ($phones as $phone => $name) {
            if ($this->sendRejected($phone, $name, $reason, (string) $batch->note, $this->reviewUrl($batch->id)) !== 'none') {
                $sent++;
            }
        }

        return $sent;
    }

    protected function requesterPhone(CampayPayoutRequest $batch)
    {
        if (\Illuminate\Support\Facades\Schema::hasColumn('campay_payout_requests', 'requester_phone')) {
            $saved = preg_replace('/\D/', '', (string) $batch->requester_phone);
            if ($saved !== '') {
                return $saved;
            }
        }
        $name = trim((string) $batch->requester_name);
        if ($name !== '') {
            $line = CampayPayout::where('request_id', $batch->id)->where('person_name', $name)->first();
            if ($line) {
                $phone = preg_replace('/\D/', '', (string) $line->phone);
                if ($phone !== '') {
                    return $phone;
                }
            }
            $user = \App\User::query()->where('is_active', 1)->where('name', $name)->first(['name', 'phone', 'additional_phone']);
            if ($user && method_exists($user, 'whatsappPhone')) {
                $phone = preg_replace('/\D/', '', (string) $user->whatsappPhone());
                if ($phone !== '') {
                    return $phone;
                }
            }
        }
        $only = CampayPayout::where('request_id', $batch->id)->get(['phone']);
        if ($only->count() === 1) {
            return preg_replace('/\D/', '', (string) $only->first()->phone);
        }

        return '';
    }

    protected function sendRejected($phone, $name, $reason, $note, $url = '')
    {
        $reason = trim((string) $reason);
        $note = trim((string) $note);

        return app(\App\Services\ClientNoticeService::class)->send($phone, $this->rejectedText($name, $reason, $note, $url), false);
    }

    protected function rejectedText($name, $reason, $note, $url = '')
    {
        $msg = \App\Support\WhatsAppMessage::statusBlock('❌', 'Request Rejected');
        $msg .= 'Dear *'.$name.'*,'."\n\n";
        $msg .= "Your payment request has been rejected.\n";
        $msg .= "\n".\App\Support\WhatsAppMessage::bullet('Reason', $reason);
        $note = trim((string) $note);
        if ($note !== '') {
            $msg .= "\n".\App\Support\WhatsAppMessage::bullet('Request', $note);
        }
        $msg .= $this->requestOpenLink($url);
        $msg .= \App\Support\WhatsAppMessage::footer();

        return $msg;
    }

    protected function requestOpenLink($url)
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '';
        }

        return \App\Support\WhatsAppMessage::actionLink('Open request', $url);
    }

    protected function requesterName(CampayPayout $line)
    {
        if (! $line->request_id) {
            return '';
        }
        $batch = CampayPayoutRequest::find($line->request_id);

        return $batch ? trim((string) $batch->requester_name) : '';
    }

    protected function notifySubmission($requester, $reason, array $lines, $url)
    {
        $parts = [];
        $total = 0;
        foreach ($lines as $line) {
            $total += (int) $line['amount'];
            $parts[] = $line['person_name'].' '.$this->moneyText($line['amount']).' XAF';
        }
        $detail = $requester.' submitted a payment request. '.implode('. ', $parts).'. Total '.$this->moneyText($total).' XAF.';
        $reason = trim((string) $reason);
        if ($reason !== '') {
            $detail .= ' Reason: '.$reason.'.';
        }
        if (function_exists('mb_strlen') && mb_strlen($detail) > 700) {
            $detail = rtrim(mb_substr($detail, 0, 699)).'…';
        }
        $phone = \App\Support\TwilioAdminCopy::PHONE;
        app(\App\Services\ClientNoticeService::class)->send($phone, $this->submittedText($this->copyName(), $total, $reason, $url, $detail));
    }

    protected function reviewUrl($id)
    {
        return route('payout.index', ['request' => (int) $id]);
    }

    protected function copyName()
    {
        $tail = substr(preg_replace('/\D/', '', \App\Support\TwilioAdminCopy::PHONE), -9);
        $user = \App\User::query()->where('is_active', 1)
            ->where(function ($query) use ($tail) {
                $query->where('phone', 'like', '%'.$tail)->orWhere('additional_phone', 'like', '%'.$tail);
            })
            ->first(['name', 'phone', 'additional_phone']);
        $name = $user ? trim((string) $user->name) : '';

        return $name !== '' ? $name : 'Admin';
    }

    protected function paidText($name, $amount, $reason, $requester = '')
    {
        $msg = \App\Support\WhatsAppMessage::statusBlock('✅', 'Payment Confirmation');
        $msg .= 'Dear *'.$name.'*,'."\n\n";
        $msg .= 'A payment of *'.$this->moneyText($amount)."* XAF has been made to you.\n";
        $msg .= $this->paidDetails($reason, $requester);
        $msg .= \App\Support\WhatsAppMessage::footer();

        return $msg;
    }

    protected function paidAdminText($name, $amount, $reason, $requester = '')
    {
        $msg = \App\Support\WhatsAppMessage::statusBlock('✅', 'Payment Confirmation');
        $msg .= 'Dear *'.$this->copyName().'*,'."\n\n";
        $msg .= 'A payment of *'.$this->moneyText($amount).'* XAF has been made to *'.$name."*.\n";
        $msg .= "\n".\App\Support\WhatsAppMessage::bullet('Paid to', $name);
        $msg .= $this->paidDetails($reason, $requester);
        $msg .= \App\Support\WhatsAppMessage::footer();

        return $msg;
    }

    protected function paidDetails($reason, $requester = '')
    {
        $msg = '';
        $requester = trim((string) $requester);
        $reason = trim((string) $reason);
        if ($requester !== '') {
            $msg .= "\n".\App\Support\WhatsAppMessage::bullet('Requested by', $requester);
        }
        if ($reason !== '' && strcasecmp($reason, 'Payout') !== 0) {
            $msg .= "\n".\App\Support\WhatsAppMessage::bullet('Reason', $reason);
        }
        $msg .= "\n".\App\Support\WhatsAppMessage::bullet('Date', date('d M Y'));

        return $msg;
    }

    public function refreshDisbursed()
    {
        $rows = CampayPayout::whereNotNull('campay_reference')
            ->where('campay_reference', '!=', '')
            ->whereIn('status', ['pending', 'failed'])
            ->orderByDesc('id')
            ->limit(20)
            ->get();
        if ($rows->count() < 1) {
            return;
        }
        $service = app(CampayPayoutService::class);
        $batches = [];
        foreach ($rows as $row) {
            $state = $this->confirmExisting($service, $row);
            if (($state === 'paid' || $state === 'failed') && $row->request_id) {
                $batches[$row->request_id] = true;
            }
        }
        foreach (array_keys($batches) as $id) {
            $batch = CampayPayoutRequest::find($id);
            if ($batch) {
                $this->closeBatch($batch);
            }
        }
    }

    protected function listedRequests($tenantId)
    {
        $rows = $this->requests($tenantId)->with('lines')->orderByDesc('id')->get()->filter(function ($batch) {
            return $batch->lines->count() > 0;
        })->values();

        $sorted = $rows->sort(function ($a, $b) {
            $ar = $this->requestRank($a);
            $br = $this->requestRank($b);
            if ($ar !== $br) {
                return $ar < $br ? -1 : 1;
            }
            $at = $a->created_at ? $a->created_at->timestamp : 0;
            $bt = $b->created_at ? $b->created_at->timestamp : 0;
            if ($at !== $bt) {
                return $at < $bt ? 1 : -1;
            }

            return (int) $b->id - (int) $a->id;
        })->values();
        foreach ($sorted as $batch) {
            $batch->list_state = $this->requestState($batch);
        }

        return $sorted;
    }

    protected function requestRank($batch)
    {
        $lines = $batch->lines;
        $awaiting = $lines->filter(function ($line) {
            return $line->status === 'pending' && trim((string) $line->campay_reference) === '';
        })->count();
        if ($awaiting > 0) {
            return 0;
        }
        if ($lines->where('status', 'pending')->count() > 0) {
            return 1;
        }
        if ($lines->where('status', 'paid')->count() < $lines->count()) {
            return 2;
        }

        return 3;
    }

    protected function requestState($batch)
    {
        $lines = $batch->lines;
        $paid = $lines->where('status', 'paid')->count();
        $waiting = $lines->filter(function ($line) {
            return $line->status !== 'paid' && trim((string) $line->campay_reference) !== '';
        })->count();
        if ($lines->count() > 0 && $paid === $lines->count()) {
            return ['label' => 'Paid', 'tone' => 'ok', 'waiting' => false];
        }
        if ($lines->where('status', 'pending')->count() > 0) {
            return ['label' => 'Pending', 'tone' => 'wait', 'waiting' => $waiting > 0];
        }
        if ($paid > 0) {
            return ['label' => 'Partly paid', 'tone' => 'wait', 'waiting' => $waiting > 0];
        }

        return ['label' => 'Not paid', 'tone' => 'no', 'waiting' => $waiting > 0];
    }

    public function settleRecorded()
    {
        $rows = CampayPayout::whereNotNull('campay_reference')
            ->where('campay_reference', '!=', '')
            ->where(function ($query) {
                $query->whereIn('status', ['pending', 'failed'])
                    ->orWhere(function ($paid) {
                        $paid->where('status', 'paid')->where('created_at', '>=', now()->subDays(14));
                    });
            })
            ->orderByDesc('id')
            ->limit(30)
            ->get();
        if ($rows->count() < 1) {
            return;
        }
        $service = app(CampayPayoutService::class);
        $batches = [];
        foreach ($rows as $row) {
            if ($this->confirmExisting($service, $row) === 'paid' && $row->request_id) {
                $batches[$row->request_id] = true;
            }
        }
        foreach (array_keys($batches) as $id) {
            $batch = CampayPayoutRequest::find($id);
            if ($batch) {
                $this->closeBatch($batch);
            }
        }
    }

    protected function submittedText($name, $amount, $reason, $url, $detail = null, $requester = '')
    {
        $msg = \App\Support\WhatsAppMessage::statusBlock('📨', 'Payment Submitted');
        $msg .= 'Dear *'.$name.'*,'."\n\n";
        if ($detail) {
            $msg .= $detail."\n";
        } else {
            $msg .= 'Your name has been submitted for a payment of *'.$this->moneyText($amount)."* XAF.\n";
        }
        $requester = trim((string) $requester);
        if ($requester !== '' && strpos((string) $detail, 'Requested by') === false) {
            $msg .= "\n".\App\Support\WhatsAppMessage::bullet('Requested by', $requester);
        }
        $reason = trim((string) $reason);
        if ($reason !== '' && strpos((string) $detail, 'Reason:') === false) {
            $msg .= "\n".\App\Support\WhatsAppMessage::bullet('Reason', $reason);
        }
        $msg .= \App\Support\WhatsAppMessage::actionLink('Accept or deny', $url);
        $msg .= \App\Support\WhatsAppMessage::footer();

        return $msg;
    }

    protected function inviteText($name, $reason, $url)
    {
        $msg = \App\Support\WhatsAppMessage::statusBlock('📋', 'Request for Payment');
        $msg .= 'Dear *'.$name.'*,'."\n\n";
        $msg .= "You have been requested to submit payment information.\n";
        $reason = trim((string) $reason);
        if ($reason !== '') {
            $msg .= "\n".\App\Support\WhatsAppMessage::bullet('Reason', $reason);
        }
        $msg .= \App\Support\WhatsAppMessage::actionLink('Submit payment information', $url);
        $msg .= \App\Support\WhatsAppMessage::footer();

        return $msg;
    }

    protected function fillMomoNames($lines)
    {
        $service = app(CampayPayoutService::class);
        @set_time_limit(90);
        $checked = 0;
        foreach ($lines as $line) {
            $line->network = $service->operatorName($line->phone);
            if ((int) $line->momo_checked === 1 || $checked >= 25) {
                continue;
            }
            $checked++;
            $holder = $this->campayHolder($line->phone);
            $name = (! empty($holder['ok']) && $holder['name'] !== '') ? substr($holder['name'], 0, 180) : '';
            $line->momo_name = $name;
            if ($name !== '') {
                $line->person_name = $name;
            }
            $line->momo_checked = 1;
            $line->save();
        }
    }

    protected function directory($q)
    {
        $like = '%'.$q.'%';
        $customers = Customer::query()->where('phone_number', '!=', '')->orderBy('name')
            ->where(function ($rows) use ($like) {
                $rows->where('name', 'like', $like)->orWhere('phone_number', 'like', $like);
            })
            ->limit(15)
            ->get(['id', 'name', 'phone_number']);
        $users = \App\User::query()
            ->where('is_active', 1)
            ->where(function ($rows) {
                $rows->whereNull('is_deleted')->orWhere('is_deleted', 0);
            })
            ->where(function ($rows) {
                $rows->where('phone', '!=', '')->orWhere('additional_phone', '!=', '');
            })
            ->where(function ($rows) use ($like) {
                $rows->where('name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('additional_phone', 'like', $like);
            })
            ->orderBy('name')
            ->limit(15)
            ->get(['id', 'name', 'phone', 'additional_phone']);
        $people = [];
        foreach ($customers as $customer) {
            $people[] = [
                'kind' => 'customer',
                'id' => (int) $customer->id,
                'name' => (string) $customer->name,
                'phone' => (string) $customer->phone_number,
            ];
        }
        foreach ($users as $user) {
            $phone = $user->whatsappPhone();
            if (! $phone) {
                continue;
            }
            $people[] = [
                'kind' => 'user',
                'id' => (int) $user->id,
                'name' => (string) $user->name,
                'phone' => (string) $phone,
            ];
        }

        return $people;
    }

    protected function searchPeople(CampayPayoutLink $link, $q)
    {
        $like = '%'.$q.'%';
        $customers = app(CloudTenantContext::class)->withoutIsolation(function () use ($link, $like) {
            $query = Customer::query()->where('phone_number', '!=', '')->orderBy('name');
            if ($link->cloud_tenant_id) {
                $query->where('cloud_tenant_id', $link->cloud_tenant_id);
            }
            $query->where(function ($rows) use ($like) {
                $rows->where('name', 'like', $like)->orWhere('phone_number', 'like', $like);
            });

            return $query->limit(15)->get(['id', 'name', 'phone_number']);
        });
        $users = \App\User::query()
            ->where('is_active', 1)
            ->where(function ($rows) {
                $rows->whereNull('is_deleted')->orWhere('is_deleted', 0);
            })
            ->where(function ($rows) {
                $rows->where('phone', '!=', '')->orWhere('additional_phone', '!=', '');
            })
            ->where(function ($rows) use ($like) {
                $rows->where('name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('additional_phone', 'like', $like);
            })
            ->orderBy('name')
            ->limit(15)
            ->get(['id', 'name', 'phone', 'additional_phone']);
        $people = [];
        foreach ($customers as $customer) {
            $people[] = [
                'kind' => 'customer',
                'id' => (int) $customer->id,
                'name' => (string) $customer->name,
                'phone' => (string) $customer->phone_number,
            ];
        }
        foreach ($users as $user) {
            $phone = $user->whatsappPhone();
            if (! $phone) {
                continue;
            }
            $people[] = [
                'kind' => 'user',
                'id' => (int) $user->id,
                'name' => (string) $user->name,
                'phone' => (string) $phone,
            ];
        }

        return $people;
    }

    protected function people(CampayPayoutLink $link, $q)
    {
        return app(CloudTenantContext::class)->withoutIsolation(function () use ($link, $q) {
            $query = Customer::query()->where('phone_number', '!=', '')->orderBy('name');
            if ($link->cloud_tenant_id) {
                $query->where('cloud_tenant_id', $link->cloud_tenant_id);
            }
            if ($q !== '') {
                $like = '%'.$q.'%';
                $query->where(function ($rows) use ($like) {
                    $rows->where('name', 'like', $like)->orWhere('phone_number', 'like', $like);
                });
            }

            return $query->limit(80)->get(['id', 'name', 'phone_number']);
        });
    }

    protected function nameOnFile(CampayPayoutLink $link, $phone, $fallback)
    {
        $customer = $this->customerByPhone($link, $phone);
        if ($customer) {
            return ['customer_id' => $customer->id, 'name' => (string) $customer->name];
        }
        $service = app(CampayPayoutService::class);
        $tail = substr($phone, -9);
        $user = \App\User::query()->where('is_active', 1)
            ->where(function ($query) use ($tail) {
                $query->where('phone', 'like', '%'.$tail)->orWhere('additional_phone', 'like', '%'.$tail);
            })
            ->limit(10)
            ->get(['id', 'name', 'phone', 'additional_phone'])
            ->first(function ($row) use ($service, $phone) {
                return $service->momoNumber($row->whatsappPhone()) === $phone;
            });
        if ($user) {
            return ['customer_id' => null, 'name' => (string) $user->name];
        }

        return ['customer_id' => null, 'name' => $fallback];
    }

    protected function customerByPhone(CampayPayoutLink $link, $phone)
    {
        $tail = substr($phone, -9);

        return app(CloudTenantContext::class)->withoutIsolation(function () use ($link, $tail, $phone) {
            $query = Customer::query()->where('phone_number', 'like', '%'.$tail);
            if ($link->cloud_tenant_id) {
                $query->where('cloud_tenant_id', $link->cloud_tenant_id);
            }
            $service = app(CampayPayoutService::class);
            foreach ($query->limit(20)->get(['id', 'name', 'phone_number']) as $customer) {
                if ($service->momoNumber($customer->phone_number) === $phone) {
                    return $customer;
                }
            }

            return null;
        });
    }

    protected function inviteRow($id)
    {
        $tenantId = $this->tenantId();
        $query = CampayPaymentInvite::query()->where('id', (int) $id);
        if ($tenantId) {
            $query->where('cloud_tenant_id', $tenantId);
        } else {
            $query->whereNull('cloud_tenant_id');
        }
        $row = $query->first();
        if (! $row) {
            abort(404);
        }

        return $row;
    }

    protected function collapseDuplicatePending($tenantId)
    {
        $batches = $this->requests($tenantId)->where('status', 'pending')->orderByDesc('id')->get();
        if ($batches->count() < 2) {
            return;
        }
        $grouped = CampayPayout::whereIn('request_id', $batches->pluck('id')->all())->get()->groupBy('request_id');
        $kept = [];
        foreach ($batches as $batch) {
            $rows = $grouped->get($batch->id, collect());
            $parts = [];
            foreach ($rows as $row) {
                $parts[] = $row->phone.'|'.(int) $row->amount;
            }
            $key = $this->requestKey($batch->requester_name, $batch->note, $parts);
            if (! isset($kept[$key])) {
                $kept[$key] = $batch;
                continue;
            }
            $newer = $kept[$key];
            $minutes = ($batch->created_at && $newer->created_at) ? $newer->created_at->diffInMinutes($batch->created_at) : 99;
            if ($minutes > 10) {
                continue;
            }
            $sent = 0;
            foreach ($rows as $row) {
                if ($row->status === 'paid' || trim((string) $row->campay_reference) !== '') {
                    $sent++;
                }
            }
            if ($sent > 0) {
                continue;
            }
            CampayPayout::where('request_id', $batch->id)->delete();
            $batch->delete();
        }
    }

    protected function recentDuplicate($tenantId, $name, $note, array $parts)
    {
        $key = $this->requestKey($name, $note, $parts);
        $batches = CampayPayoutRequest::query()->where('status', 'pending')->orderByDesc('id')->limit(20);
        if ($tenantId) {
            $batches->where('cloud_tenant_id', $tenantId);
        } else {
            $batches->whereNull('cloud_tenant_id');
        }
        $batches = $batches->get();
        if ($batches->count() < 1) {
            return false;
        }
        $grouped = CampayPayout::whereIn('request_id', $batches->pluck('id')->all())->get()->groupBy('request_id');
        foreach ($batches as $batch) {
            $rows = $grouped->get($batch->id, collect());
            $existing = [];
            foreach ($rows as $row) {
                $existing[] = $row->phone.'|'.(int) $row->amount;
            }
            if ($this->requestKey($batch->requester_name, $batch->note, $existing) !== $key) {
                continue;
            }
            if ($batch->created_at && $batch->created_at->gt(now()->subMinutes(10))) {
                return true;
            }
        }

        return false;
    }

    protected function requestKey($name, $note, array $parts)
    {
        sort($parts);

        return strtolower(trim((string) $name)).'|'.strtolower(trim((string) $note)).'|'.implode(',', $parts);
    }

    protected function requests($tenantId)
    {
        $query = CampayPayoutRequest::query();
        if ($tenantId) {
            $query->where('cloud_tenant_id', $tenantId);
        }

        return $query;
    }

    protected function history($tenantId)
    {
        $query = CampayPayout::query()->where('status', '!=', 'pending');
        if ($tenantId) {
            $ids = CampayPayoutRequest::where('cloud_tenant_id', $tenantId)->pluck('id');
            $query->where(function ($rows) use ($ids) {
                $rows->whereIn('request_id', $ids->all())->orWhereNull('request_id');
            });
        }

        return $query;
    }

    protected function totals(array $ids)
    {
        if (! $ids) {
            return collect();
        }

        return CampayPayout::whereIn('request_id', $ids)
            ->selectRaw('request_id, count(*) as people, sum(amount) as total')
            ->groupBy('request_id')
            ->get()
            ->keyBy('request_id');
    }

    protected function link($token)
    {
        $link = CampayPayoutLink::where('token', $token)->first();
        if (! $link) {
            abort(404);
        }

        return $link;
    }

    protected function tenantId()
    {
        return app(CloudTenantContext::class)->id();
    }

    protected function guard()
    {
        if (! Auth::check() || ! in_array((int) Auth::user()->role_id, [1, 2], true)) {
            abort(403);
        }
    }

    /**
     * Money leaves only after a fresh WhatsApp code. Save, reject, and delete do not use this.
     *
     * @return \Illuminate\Http\RedirectResponse|null
     */
    public function sendCode(Request $request)
    {
        $this->guard();
        $user = Auth::user();
        $phone = $user ? trim((string) $user->phone) : '';
        if ($phone === '' && method_exists($user, 'whatsappPhone')) {
            $phone = trim((string) $user->whatsappPhone());
        }
        if ($phone === '') {
            return response()->json(['ok' => false, 'message' => 'Add a WhatsApp number on your account before sending money. Nothing was paid.'], 422);
        }
        $sent = \App\Support\PayoutStepUp::send($request, $phone);
        if ($sent === 'kept') {
            return response()->json(['ok' => true, 'message' => 'Use the code already sent to your WhatsApp. This payment does not get another code for 5 minutes.']);
        }
        if ($sent !== true) {
            $message = is_string($sent) && $sent !== ''
                ? $sent
                : 'The withdrawal code could not be sent. Nothing was paid.';

            return response()->json(['ok' => false, 'message' => $message], 422);
        }

        return response()->json(['ok' => true, 'message' => 'The code was sent to your WhatsApp. Enter it here. Nothing is paid until you approve.']);
    }

    protected function stepUp(Request $request)
    {
        if (\App\Support\PayoutStepUp::passes($request)) {
            return null;
        }
        $typed = trim((string) $request->input('payout_code', '')) !== '';

        return back()->withInput()->with(
            'not_permitted',
            $typed
                ? 'That withdrawal code is wrong or has expired. Nothing was paid.'
                : 'Enter the WhatsApp code in the approval window. Nothing was paid.'
        );
    }
}
