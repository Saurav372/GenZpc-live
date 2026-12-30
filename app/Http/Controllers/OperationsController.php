<?php

namespace App\Http\Controllers;

use App\Commerce;
use App\Models\User;
use App\QrCode;
use App\Shop;
use App\Staff;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use OTPHP\TOTP;
use Symfony\Component\HttpKernel\Exception\HttpException;

class OperationsController extends Controller
{
    public function mfa(Request $r)
    {
        $u = $r->user();
        abort_unless($u->admin, 403);
        $key = 'enroll-'.$u->id;
        if ($u->mfa_secret === null && ! session()->has($key)) {
            session([$key => TOTP::generate()->getSecret()]);
        }
        $secret = $u->mfa_secret ? null : session($key);
        if ($r->isMethod('get')) {
            $qr = null;
            if ($secret) {
                $totp = TOTP::createFromSecret($secret);
                $totp->setLabel($u->email);
                $totp->setIssuer('GENZPC');
                $qr = QrCode::svg($totp->getProvisioningUri());
            }

            return response()->view('mfa', compact('secret', 'qr'))->header('Cache-Control', 'no-store');
        }
        $r->validate(['code' => 'required|digits:6']);
        if ($secret) {
            $r->validate(['password' => 'required|current_password']);
        }
        $step = intdiv(time(), 30);
        Commerce::check(TOTP::createFromSecret($u->mfa_secret ?? $secret)->verify($r->code), 'Incorrect or expired code.');
        $query = DB::table('users')->where('id', $u->id)->where(fn ($q) => $q->whereNull('last_step')->orWhere('last_step', '<', $step));
        $patch = ['last_step' => $step];
        if ($secret) {
            $query->whereNull('mfa_secret');
            $patch['mfa_secret'] = encrypt($secret, false);
        }
        Commerce::check((bool) $query->update($patch), 'Wait for the next authenticator code.');
        session()->forget($key);
        session()->regenerate();
        session(['staff_verified' => $u->id, 'staff_activity' => time()]);
        Commerce::log('Staff MFA verified', "Staff $u->id");

        return redirect('/admin');
    }

    public function staff(Request $r)
    {
        $d = $r->validate(['email' => 'required|email|max:191', 'role' => 'required|in:admin,product,inventory,orders,accounts,support,warehouse,sales,disabled', 'permissions' => 'nullable|array', 'permissions.*' => 'string|in:'.implode(',', array_unique(array_merge(...array_values(Staff::DEFAULTS)))), 'password' => 'required|current_password', 'name' => 'nullable|string|max:100', 'initial' => 'nullable|string|min:14|max:128']);
        $u = User::where('email', $d['email'])->first();
        if (! $u) {
            Commerce::check(! empty($d['name']) && ! empty($d['initial']) && $d['role'] !== 'disabled', 'Enter a staff name and initial password.');
            $u = new User(['name' => $d['name'], 'email' => $d['email'], 'password' => $d['initial']]);
        } else {
            abort_if(in_array($u->role, ['owner', 'customer'], true), 403);
        }
        $u->admin = $d['role'] !== 'disabled';
        $u->role = $d['role'];
        $u->permissions = $r->boolean('custom') ? ($d['permissions'] ?? []) : null;
        $u->save();
        DB::table('sessions')->where('user_id', $u->id)->delete();
        Commerce::log('Staff access updated', "Staff $u->id", ['role' => $u->role, 'permissions' => $u->permissions]);

        return back()->with('notice', 'Staff access saved.');
    }

    public function bundle(Request $r)
    {
        if ($r->id) {
            $b = DB::table('bundles')->find($r->integer('id'));
            abort_unless($b, 404);
            DB::table('bundles')->where('id', $b->id)->update(['enabled' => ! $b->enabled]);
            Commerce::log('Toggle bundle', "Bundle $b->id");

            return back();
        }
        $data = $r->validate(['name' => 'required|string|max:120', 'description' => 'required|string|max:1000', 'method' => 'required|in:fixed,flat,percent', 'amount' => 'required|integer|min:1|max:20000000', 'cap' => 'required|integer|min:1|max:99', 'starts' => 'required|date', 'ends' => 'required|date|after_or_equal:starts', 'items' => 'required|array', 'items.*' => 'nullable|integer|min:0|max:99']);
        $items = array_filter($data['items']);
        Commerce::check(count($items) >= 2, 'Select at least two different items.');
        $rows = DB::table('variants')->where('published', true)->whereIn('id', array_keys($items))->get();
        Commerce::check($rows->count() === count($items), 'All items must be published.');
        $base = $rows->sum(fn ($v) => $v->price * $items[$v->id]);
        if ($data['method'] !== 'percent') {
            $data['amount'] *= 100;
        }
        Commerce::check($data['amount'] < ($data['method'] === 'percent' ? 100 : $base), 'Check the bundle amount. It must provide a saving and keep a positive selling price.');
        $data['items'] = json_encode($items);
        $id = DB::table('bundles')->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
        Commerce::log('Created bundle', "Bundle $id");

        return back()->with('notice', 'Bundle created.');
    }

    public function assign(Request $r, int $id)
    {
        $r->validate(['assigned_to' => 'nullable|integer']);
        $row = DB::table('requests')->where('kind', 'Enquiry')->find($id);
        abort_unless($row, 404);
        if ($r->assigned_to) {
            abort_unless(User::where('admin', true)->whereIn('role', ['owner', 'sales', 'admin'])->find($r->assigned_to), 422);
        }
        DB::table('requests')->where('id', $id)->update(['assigned_to' => $r->assigned_to]);
        Commerce::log('Sales assignment', "Enquiry $id", ['from' => $row->assigned_to, 'to' => $r->assigned_to]);

        return back();
    }

    public function stock(Request $r, int $id)
    {
        $r->validate(['stock' => 'required|integer|min:0|max:1000000', 'threshold' => 'nullable|integer|min:0|max:100000', 'version' => 'required|integer', 'reason' => 'required|string|max:160']);
        DB::transaction(function () use ($r, $id) {
            $v = DB::table('variants')->lockForUpdate()->find($id);
            abort_unless($v, 404);
            Commerce::check($v->version == $r->version && $r->stock >= $v->reserved, 'Refresh this record and check reservations.');
            DB::table('variants')->where('id', $id)->update(['stock' => $r->stock, 'threshold' => $r->threshold ?? -1, 'version' => $v->version + 1, 'updated_at' => now()]);
            Commerce::movement($v, $r->reason);
            Commerce::restock($id);
            Commerce::log('Stock adjustment', $v->sku, ['old' => $v->stock, 'stock' => $r->stock, 'old_threshold' => $v->threshold, 'threshold' => $r->threshold, 'reason' => $r->reason]);
        });

        return back()->with('notice', 'Inventory updated.');
    }

    public function quote(Request $r, string $share)
    {
        $q = DB::table('requests')->where(['share' => $share, 'kind' => 'quote'])->where('created_at', '>', now()->subDay())->first();
        abort_unless($q, 404);

        return $this->renderQuote($q, $r, false);
    }

    public function quotePrint(Request $r, string $share)
    {
        $q = DB::table('requests')->where(['share' => $share, 'kind' => 'quote'])->where('created_at', '>', now()->subDay())->first();
        abort_unless($q, 404);

        return $this->renderQuote($q, $r, true);
    }

    public function adminQuote(Request $r, int $id)
    {
        $q = DB::table('requests')->where('kind', 'quote')->find($id);
        abort_unless($q, 404);

        return $this->renderQuote($q, $r, false);
    }

    public function adminQuotePrint(Request $r, int $id)
    {
        $q = DB::table('requests')->where('kind', 'quote')->find($id);
        abort_unless($q, 404);

        return $this->renderQuote($q, $r, true);
    }

    /**
     * Prepare the 16-slot corporate quotation payload and render either a 1-page A4 landscape PDF or print view.
     */
    private function renderQuote(object $q, Request $r, bool $isPrint)
    {
        $data = json_decode($q->details);
        $user = $q->user_id ? DB::table('users')->find($q->user_id) : null;

        $customerName = trim((string) $r->query('name', ''));
        $customerContact = trim((string) $r->query('contact', ''));

        if ($customerName === '' && $customerContact === '') {
            if (! empty($data->prepared_for)) {
                $segments = array_values(array_filter(array_map('trim', explode('·', (string) $data->prepared_for))));
                $contactParts = [];
                foreach ($segments as $seg) {
                    if (str_contains($seg, '@') || preg_match('/^\+?\d[\d\s-]{7,}$/', $seg)) {
                        $contactParts[] = $seg;
                    } elseif ($customerName === '') {
                        $customerName = $seg;
                    } else {
                        $contactParts[] = $seg;
                    }
                }
                $customerContact = implode(' · ', $contactParts);
            } elseif ($user && ! $user->admin) {
                $customerName = (string) ($user->name ?? '');
                $customerContact = implode(' · ', array_filter([$user->mobile ?? null, $user->email ?? null]));
            }
        }

        $customerName = mb_substr($customerName, 0, 120);
        $customerContact = mb_substr($customerContact, 0, 160);

        $slots = [
            1 => ['label' => 'Processor (CPU)', 'item' => null],
            2 => ['label' => 'Motherboard', 'item' => null],
            3 => ['label' => 'CPU Cooler (Air / AIO)', 'item' => null],
            4 => ['label' => 'RAM (Memory)', 'item' => null],
            5 => ['label' => 'Graphics Card (GPU)', 'item' => null],
            6 => ['label' => 'Primary Storage (NVMe SSD)', 'item' => null],
            7 => ['label' => 'Secondary Storage (SSD / HDD)', 'item' => null],
            8 => ['label' => 'Power Supply (PSU)', 'item' => null],
            9 => ['label' => 'Cabinet (PC Case)', 'item' => null],
            10 => ['label' => 'Case Fans / RGB Accessories', 'item' => null],
            11 => ['label' => 'Operating System', 'item' => null],
            12 => ['label' => 'Monitor', 'item' => null],
            13 => ['label' => 'Keyboard & Mouse / Peripherals', 'item' => null],
            14 => ['label' => 'UPS / Power Backup', 'item' => null],
            15 => ['label' => 'Insured Shipping / Same Day Delivery', 'item' => null],
            16 => ['label' => 'EXTRA', 'item' => null],
        ];

        $categoryMap = [
            'Processors' => 1,
            'Motherboards' => 2,
            'Cooling' => 3,
            'Memory' => 4,
            'Graphics cards' => 5,
            'Storage' => 6,
            'Power supplies' => 8,
            'Cases' => 9,
            'Monitors' => 12,
            'Peripherals' => 13,
        ];

        $extras = [];
        foreach ($data->parts ?? [] as $part) {
            $cat = (string) ($part->category ?? '');
            $nameLower = strtolower((string) ($part->name ?? ''));
            $qty = max(1, (int) ($part->qty ?? 1));
            $unit = (int) ($part->price ?? 0);
            $label = trim((string) ($part->name ?? ''));
            $opt = trim((string) ($part->option ?? ''));
            if ($opt !== '' && stripos($label, $opt) === false) {
                $label .= ' ('.$opt.')';
            }
            $entry = ['name' => $label, 'sku' => (string) ($part->sku ?? ''), 'qty' => $qty, 'unit' => $unit, 'amount' => $unit * $qty];

            $target = $categoryMap[$cat] ?? null;
            if ($target === 6 && $slots[6]['item'] !== null && $slots[7]['item'] === null) {
                $target = 7;
            }
            if ($target === null && $cat === 'Accessories') {
                if (str_contains($nameLower, 'monitor') || str_contains($nameLower, 'display')) {
                    $target = 12;
                } elseif (preg_match('/\b(keyboard|mouse|headset|headphone|mousepad)\b/', $nameLower)) {
                    $target = 13;
                } elseif (preg_match('/\b(ups|inverter)\b/', $nameLower)) {
                    $target = 14;
                } elseif (preg_match('/\b(fan|argb|rgb|strip|hub|splitter|cable)\b/', $nameLower)) {
                    $target = 10;
                }
            }

            if ($target !== null && $slots[$target]['item'] === null) {
                $slots[$target]['item'] = $entry;
            } else {
                $extras[] = $entry;
            }
        }

        foreach ($extras as $extra) {
            if ($slots[16]['item'] === null) {
                $slots[16]['item'] = $extra;
            } else {
                $slots[16]['item']['name'] .= ' + '.$extra['name'];
                $slots[16]['item']['qty'] += $extra['qty'];
                $slots[16]['item']['amount'] += $extra['amount'];
                $slots[16]['item']['unit'] = (int) round($slots[16]['item']['amount'] / max(1, $slots[16]['item']['qty']));
            }
        }

        $grossTotal = (int) ($data->total ?? array_sum(array_map(fn ($s) => $s['item']['amount'] ?? 0, $slots)));
        $discount = max(0, (int) ($data->discount ?? 0));
        $grandTotal = max(0, $grossTotal - $discount);
        $exclGst = (int) round($grossTotal * 100 / 118);
        $gstTax = $grossTotal - $exclGst;
        $advance = (int) round($grandTotal * 0.10);
        $balance = $grandTotal - $advance;

        $quoteNo = 'GP-QT-'.str_pad((string) $q->id, 3, '0', STR_PAD_LEFT);
        $quoteDate = Carbon::parse($q->created_at)->setTimezone('Asia/Kolkata')->format('d-M-Y');

        $logoPath = public_path('brand/genzpc-logo-white.png');
        $logoSrc = is_file($logoPath) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath)) : '';

        $pdfUrl = $r->is('admin/*') ? "/admin/quotes/$q->id/pdf" : "/quotes/$q->share/pdf";
        if ($customerName !== '' || $customerContact !== '') {
            $pdfUrl .= '?'.http_build_query(array_filter(['name' => $customerName, 'contact' => $customerContact]));
        }

        $viewData = compact(
            'q', 'data', 'slots', 'customerName', 'customerContact',
            'quoteNo', 'quoteDate', 'grossTotal', 'discount', 'grandTotal',
            'exclGst', 'gstTax', 'advance', 'balance', 'logoSrc', 'isPrint', 'pdfUrl'
        ) + ['autoPrint' => $r->boolean('autoprint'), 'inFrame' => $r->boolean('iframe')];

        if ($isPrint) {
            return response()->view('quote-pdf', $viewData)->header('Cache-Control', 'no-store');
        }

        $pdf = new Dompdf;
        $pdf->setPaper('A4', 'landscape');
        $pdf->loadHtml(view('quote-pdf', $viewData)->render());
        $pdf->render();

        return response()->streamDownload(fn () => print ($pdf->output()), "$quoteNo.pdf", ['Content-Type' => 'application/pdf', 'Cache-Control' => 'no-store']);
    }

    public function report(Request $r)
    {
        $r->validate(['from' => 'required|date_format:Y-m-d', 'to' => 'required|date_format:Y-m-d|after_or_equal:from']);
        $from = Carbon::parse($r->from, 'Asia/Kolkata');
        $end = Carbon::parse($r->to, 'Asia/Kolkata')->addDay();
        Commerce::check($end->lte($from->copy()->addMonthsNoOverflow(3)), 'Select at most three months by order date.');

        return DB::transaction(function () use ($from, $end) {
            $orders = DB::table('orders')->where('created_at', '>=', $from->utc())->where('created_at', '<', $end->utc())->orderBy('id')->get()->keyBy('id');
            $sheets = ['Orders' => [['Order', 'Order date IST', 'Batch', 'Type', 'Mode', 'Status', 'Tally reference', 'Freight INR', 'Discount INR', 'Total INR', 'Paid INR', 'Fees INR']],
                'Order Items' => [['Order', 'SKU', 'Description', 'HSN', 'Quantity', 'GST %', 'Gross INR', 'Discount INR', 'Final INR', 'Bundle']],
                'GST Summary' => [['Order', 'GST %', 'Taxable INR', 'Tax INR', 'Inclusive INR']],
                'Payments' => [['Order', 'Time IST', 'Channel', 'Reference', 'Amount INR']]];
            $time = fn ($t) => Carbon::parse($t, 'UTC')->setTimezone('Asia/Kolkata')->format('Y-m-d H:i:s');
            foreach ($orders as $o) {
                $sheets['Orders'][] = [$o->id, $time($o->created_at), $o->batch, $o->kind, $o->mode, $o->status, $o->invoice, $o->shipping / 100, $o->discount / 100, $o->total / 100, $o->paid / 100, $o->fees / 100];
            }
            $gst = [];
            foreach (DB::table('order_lines')->whereIntegerInRaw('order_id', $orders->keys()->all())->orderBy('order_id')->cursor() as $l) {
                $p = json_decode($l->snapshot);
                $gross = $l->price * $l->qty;
                $net = $p->final ?? $gross;
                $sheets['Order Items'][] = [$l->order_id, $p->sku, $p->name, $p->hsn ?? null, $l->qty, (float) $p->gst, $gross / 100, ($gross - $net) / 100, $net / 100, $p->bundle ?? null];
                $gst[$l->order_id][$p->gst] = ($gst[$l->order_id][$p->gst] ?? 0) + $net;
            }
            foreach ($gst as $id => $rates) {
                foreach ($rates as $rate => $total) {
                    $base = round($total * 100 / (100 + $rate));
                    $sheets['GST Summary'][] = [$id, (float) $rate, $base / 100, ($total - $base) / 100, $total / 100];
                }
            }
            foreach (DB::table('transactions')->whereIntegerInRaw('order_id', $orders->keys()->all())->orderBy('id')->cursor() as $p) {
                $sheets['Payments'][] = [$p->order_id, $time($p->created_at), $p->channel, $p->reference, $p->amount / 100];
            }
            Commerce::log('Accountant export', 'Orders', ['from' => $from, 'until' => $end, 'count' => count($orders)]);

            return response()->json($sheets)->header('Cache-Control', 'no-store');
        });
    }

    public function invoice(Request $r, int $id)
    {
        $r->validate(['invoice' => 'required|string|max:80', 'fees' => 'required|decimal:0,2|numeric|min:0|max:1000000']);
        abort_unless(DB::table('orders')->find($id), 404);
        DB::table('orders')->where('id', $id)->update(['invoice' => $r->invoice, 'fees' => round($r->fees * 100)]);
        Commerce::log('Recorded Tally reference', "Order $id", $r->only('invoice', 'fees'));

        return back();
    }

    public function packing(int $id)
    {
        $order = DB::table('orders')->find($id);
        abort_unless($order, 404);
        Commerce::check(in_array($order->status, ['Processing', 'Assembling', 'Packed', 'Ready for pickup', 'Paid at pickup', 'Dispatched', 'Collected', 'Delivered']), 'Order on hold or not ready for packing.');
        $lines = DB::table('order_lines')->where('order_id', $id)->get();
        Commerce::log('Packing slip', "Order $id");

        return response()->view('packing', compact('order', 'lines'))->header('Cache-Control', 'no-store');
    }

    public function rules(Request $r)
    {
        $r->validate(['rules' => 'required|json|max:100000', 'ids' => 'required|array|size:8', 'ids.*' => 'required|integer|distinct', 'action' => 'required|in:test,publish']);
        $rules = json_decode($r->rules, true);
        validator(['rules' => $rules], ['rules' => 'required|array|list|max:150', 'rules.*' => 'array:name,left,right,attr,other,op,severity,type', 'rules.*.name' => 'required|string|max:100|distinct', 'rules.*.left' => 'required|string', 'rules.*.right' => 'required|string', 'rules.*.attr' => 'required|string', 'rules.*.other' => 'required|string', 'rules.*.op' => 'required|in:=,>=,<=,contains', 'rules.*.severity' => 'required|in:Critical,Warning,Information', 'rules.*.type' => 'nullable|in:Air,Liquid'])->validate();
        $catalog = collect(Shop::catalog()['items'])->keyBy('id');
        $schema = $catalog->groupBy('category')->map(fn ($items) => $items->flatMap(fn ($v) => array_keys($v['specs']))->unique());
        $defaults = collect(json_decode(file_get_contents(resource_path('rules.json')), true));
        foreach ($rules as $rule) {
            foreach (['left' => 'attr', 'right' => 'other'] as $column => $key) {
                $category = $rule[$column];
                $attribute = $rule[$key];
                Commerce::check(($schema->get($category)?->contains($attribute) ?? false) || $defaults->contains(fn ($d) => $d[$column] === $category && $d[$key] === $attribute), 'Unknown category or attribute: '.$attribute);
            }
        }
        $parts = $catalog->only($r->ids);
        Commerce::check(count($parts) === 8, 'Select eight published components.');
        $signature = hash('sha256', json_encode([$rules, $parts->values(), Shop::rules()]));
        if ($r->action === 'test') {
            try {
                Shop::compatible($parts, $rules);
                $result = 'No critical conflict found. Check missing specifications manually.';
            } catch (HttpException $e) {
                $result = 'Blocked by '.($e->getMessage() ?: 'invalid selection');
            }
            session(['tested_rules' => $signature]);

            return back()->withInput()->with('notice', $result.' Review the result before publishing.');
        }
        Commerce::check(session()->pull('tested_rules') === $signature, 'Test this exact revision and sample first.');
        DB::transaction(function () use ($rules) {
            DB::table('preferences')->updateOrInsert(['name' => 'rules'], ['value' => json_encode($rules)]);
            DB::table('rule_history')->insert(['rules' => json_encode($rules), 'user_id' => auth()->id(), 'created_at' => now()]);
            Commerce::log('Published compatibility rules', 'Builder', ['count' => count($rules)]);
        });

        return back()->with('notice', 'Rules published.');
    }

    public function retry(int $id)
    {
        abort_unless(DB::table('messages')->where('id', $id)->whereIn('status', ['failed', 'logged', 'sent'])->update(['status' => 'pending', 'updated_at' => now()]), 409);
        Commerce::log('Email requeued', "Message $id");

        return back();
    }

    public function freight(Request $r)
    {
        $r->validate(['rules' => 'required|json|max:100000']);
        $rules = json_decode($r->rules, true);
        validator(['rules' => $rules], ['rules' => 'present|array|list|max:300', 'rules.*.class' => 'required|in:STANDARD,BULKY_PART,FULL_PC', 'rules.*.prefix' => 'required|digits_between:1,6', 'rules.*.divisor' => 'required|numeric|min:1', 'rules.*.max_kg' => 'required|numeric|min:0.01', 'rules.*.rate' => 'required|numeric|min:0', 'rules.*.insurance' => 'required|numeric|min:0', 'rules.*.handling' => 'required|numeric|min:0', 'rules.*.gst' => 'required|numeric|min:0|max:100', 'rules.*.free_above' => 'nullable|numeric|min:0'])->validate();
        $old = DB::table('preferences')->where('name', 'freight_rules')->value('value');
        DB::table('preferences')->updateOrInsert(['name' => 'freight_rules'], ['value' => json_encode($rules)]);
        Commerce::log('Freight rules', 'Delivery', compact('old', 'rules'));

        return back();
    }
}
