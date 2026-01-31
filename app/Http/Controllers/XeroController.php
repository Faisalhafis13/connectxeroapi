<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\XeroToken;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Support\Facades\DB;

class XeroController extends Controller
{
    private $clientId;
    private $clientSecret;
    private $redirectUri;

    public function __construct()
    {
        $this->clientId     = env('XERO_CLIENT_ID');
        $this->clientSecret = env('XERO_CLIENT_SECRET');
        $this->redirectUri  = env('XERO_REDIRECT_URI');
    }

    // =====================================================
    // 1️⃣ LOGIN KE XERO
    // =====================================================
    public function redirectToXero()
    {
        $url = 'https://login.xero.com/identity/connect/authorize?' . http_build_query([
            'response_type' => 'code',
            'client_id'     => $this->clientId,
            'redirect_uri'  => $this->redirectUri,
            'scope'         => 'offline_access accounting.transactions accounting.settings',
            'state'         => csrf_token(),
        ]);

        return redirect($url);
    }

    // =====================================================
    // 2️⃣ CALLBACK XERO
    // =====================================================
    public function callback(Request $request)
    {
        $code = $request->get('code');

        $tokenResponse = Http::asForm()->post(
            'https://identity.xero.com/connect/token',
            [
                'grant_type'     => 'authorization_code',
                'code'           => $code,
                'redirect_uri'   => $this->redirectUri,
                'client_id'      => $this->clientId,
                'client_secret'  => $this->clientSecret,
            ]
        );

        $tokenData = $tokenResponse->json();

        $connections = Http::withHeaders([
            'Authorization' => 'Bearer ' . $tokenData['access_token'],
        ])->get('https://api.xero.com/connections')->json();

        $tenantId = $connections[0]['tenantId'];

        XeroToken::updateOrCreate(
            ['tenant_id' => $tenantId],
            [
                'access_token'  => $tokenData['access_token'],
                'refresh_token' => $tokenData['refresh_token'],
                'expires_at'    => time() + $tokenData['expires_in'] - 60,
            ]
        );

        return redirect('/');
    }

    // =====================================================
    // 🔄 TOKEN HANDLING
    // =====================================================
    private function getToken()
    {
        return XeroToken::first();
    }

    private function refreshTokenIfNeeded()
    {
        $token = $this->getToken();
        if (!$token) return null;

        if (time() > $token->expires_at) {
            $response = Http::asForm()->post(
                'https://identity.xero.com/connect/token',
                [
                    'grant_type'     => 'refresh_token',
                    'refresh_token'  => $token->refresh_token,
                    'client_id'      => $this->clientId,
                    'client_secret'  => $this->clientSecret,
                ]
            );

            $data = $response->json();

            $token->update([
                'access_token'  => $data['access_token'],
                'refresh_token' => $data['refresh_token'],
                'expires_at'    => time() + $data['expires_in'] - 60,
            ]);
        }

        return $token;
    }

    // =====================================================
    // 3️⃣ GET INVOICES
    // =====================================================
public function getInvoices()
{
    $token = $this->refreshTokenIfNeeded();
    if (!$token) {
        return response()->json(['error' => 'Belum login Xero'], 401);
    }

    $response = Http::withHeaders([
        'Authorization'  => 'Bearer '.$token->access_token,
        'Xero-tenant-id' => $token->tenant_id,
        'Accept'         => 'application/json',
    ])->get('https://api.xero.com/api.xro/2.0/Invoices', [
        'order' => 'Date DESC'
    ]);

    return response()->json($response->json());
}
    // =====================================================
    // 4️⃣ CREATE INVOICE
    // =====================================================
    public function createInvoice(Request $request)
    {
        $request->validate([
            'customer_name' => 'required|string',
            'total'         => 'required|numeric',
        ]);

        $token = $this->refreshTokenIfNeeded();
        if (!$token) {
            return response()->json(['error' => 'Belum login Xero'], 401);
        }

        $payload = [
            'Invoices' => [
                [
                    'Type' => 'ACCREC',
                    'Contact' => ['Name' => $request->customer_name],
                    'Date' => date('Y-m-d'),
                    'DueDate' => date('Y-m-d', strtotime('+3 days')),
                    'LineItems' => [
                        [
                            'Description' => 'Invoice from Web',
                            'Quantity'    => 1,
                            'UnitAmount'  => $request->total,
                            'AccountCode' => '200',
                        ]
                    ],
                ]
            ]
        ];

        $response = Http::withHeaders([
            'Authorization'  => 'Bearer ' . $token->access_token,
            'Xero-tenant-id' => $token->tenant_id,
            'Accept'         => 'application/json',
            'Content-Type'   => 'application/json',
        ])->post('https://api.xero.com/api.xro/2.0/Invoices', $payload);

        return response()->json($response->json(), $response->status());
    }

    // =====================================================
    // 5️⃣ UPDATE INVOICE
    // =====================================================
    public function updateInvoice(Request $request, $invoiceId)
    {
        $request->validate([
            'customer_name' => 'required|string',
            'total'         => 'required|numeric',
        ]);

        $token = $this->refreshTokenIfNeeded();
        if (!$token) {
            return response()->json(['error' => 'Belum login Xero'], 401);
        }

        $payload = [
            'Invoices' => [
                [
                    'InvoiceID' => $invoiceId,
                    'Contact'   => ['Name' => $request->customer_name],
                    'LineItems' => [
                        [
                            'Description' => 'Updated Invoice',
                            'Quantity'    => 1,
                            'UnitAmount'  => $request->total,
                            'AccountCode' => '200',
                        ]
                    ],
                ]
            ]
        ];

        $response = Http::withHeaders([
            'Authorization'  => 'Bearer ' . $token->access_token,
            'Xero-tenant-id' => $token->tenant_id,
            'Accept'         => 'application/json',
            'Content-Type'   => 'application/json',
        ])->post('https://api.xero.com/api.xro/2.0/Invoices', $payload);

        return response()->json($response->json(), $response->status());
    }

    // =====================================================
    // 6️⃣ DELETE INVOICE (VOID)
    // =====================================================
    public function deleteInvoice($invoiceId)
    {
        $token = $this->refreshTokenIfNeeded();
        if (!$token) {
            return response()->json(['error' => 'Belum login Xero'], 401);
        }

        $payload = [
            'Invoices' => [
                ['InvoiceID' => $invoiceId, 'Status' => 'VOIDED']
            ]
        ];

        $response = Http::withHeaders([
            'Authorization'  => 'Bearer ' . $token->access_token,
            'Xero-tenant-id' => $token->tenant_id,
            'Accept'         => 'application/json',
            'Content-Type'   => 'application/json',
        ])->post('https://api.xero.com/api.xro/2.0/Invoices', $payload);

        if ($response->failed()) {
            return response()->json([
                'error' => 'Gagal VOID invoice',
                'xero_response' => $response->json()
            ], $response->status());
        }

        return response()->json([
            'message' => 'Invoice berhasil di-VOID',
            'invoice_id' => $invoiceId,
            'data' => $response->json()
        ]);
    }

    // =====================================================
    // 7️⃣ SEND BULK INVOICES
    // =====================================================
    public function sendBulkInvoices(Request $request)
    {
        $token = $this->refreshTokenIfNeeded();
        if (!$token) return response()->json(['error'=>'Belum login Xero'],401);

        $inv = $request->input('invoice');
        if(!$inv) return response()->json(['error'=>'Data invoice kosong'],400);

        $payload = [
            'Invoices' => [[
                'Type'    => 'ACCREC',
                'Contact' => ['Name'=>$inv['customer_name']],
                'Date'    => $inv['Date'] ?? date('Y-m-d'),
                'DueDate' => $inv['DueDate'] ?? date('Y-m-d', strtotime('+3 days')),
                'LineItems' => $inv['LineItems'] ?? []
            ]]
        ];

        $response = Http::withHeaders([
            'Authorization'  => 'Bearer '.$token->access_token,
            'Xero-tenant-id' => $token->tenant_id,
            'Accept'         => 'application/json',
            'Content-Type'   => 'application/json',
        ])->post('https://api.xero.com/api.xro/2.0/Invoices', $payload);

        $resData = $response->json();

        if(isset($resData['Invoices'][0]['InvoiceID'])){
            $xeroId = $resData['Invoices'][0]['InvoiceID'];

            $invoiceDb = Invoice::create([
                'xero_invoice_id' => $xeroId,
                'customer_name'   => $inv['customer_name'],
                'total'           => $inv['total'] ?? 0,
                'status'          => $resData['Invoices'][0]['Status'] ?? 'DRAFT'
            ]);

            foreach($inv['LineItems'] as $item){
                InvoiceItem::create([
                    'customer_id' => $invoiceDb->id,
                    'description' => $item['Description'] ?? '-',
                    'quantity'    => $item['Quantity'] ?? 1,
                    'unit_amount' => $item['UnitAmount'] ?? 0
                ]);
            }
        }

        return response()->json([
            'message' => 'Invoice berhasil dikirim & disimpan',
            'xero_id' => $resData['Invoices'][0]['InvoiceID'] ?? null
        ]);
    }

    // =====================================================
    // 8️⃣ VOID INVOICE
    // =====================================================
public function voidAllInvoices()
{
    $token = $this->refreshTokenIfNeeded();
    if (!$token) return response()->json(['error'=>'Belum login Xero'],401);

    $res = Http::withHeaders([
        'Authorization'  => 'Bearer '.$token->access_token,
        'Xero-tenant-id' => $token->tenant_id,
        'Accept'         => 'application/json',
    ])->get('https://api.xero.com/api.xro/2.0/Invoices');

    $invoices = $res->json()['Invoices'] ?? [];

    $summary = [
        'deleted_draft' => 0,
        'voided' => 0,
        'failed' => 0
    ];

    foreach($invoices as $inv){
        try{
            // 🔥 DRAFT → DELETE
            if($inv['Status'] === 'DRAFT'){
                Http::withHeaders([
                    'Authorization'  => 'Bearer '.$token->access_token,
                    'Xero-tenant-id' => $token->tenant_id,
                    'Content-Type'   => 'application/json',
                ])->post('https://api.xero.com/api.xro/2.0/Invoices', [
                    'Invoices' => [[
                        'InvoiceID' => $inv['InvoiceID'],
                        'Status'    => 'DELETED'
                    ]]
                ]);
                $summary['deleted_draft']++;
            }

            // 🔥 AUTHORISED / SUBMITTED → VOID
            if(in_array($inv['Status'], ['AUTHORISED','SUBMITTED'])){
                Http::withHeaders([
                    'Authorization'  => 'Bearer '.$token->access_token,
                    'Xero-tenant-id' => $token->tenant_id,
                    'Content-Type'   => 'application/json',
                ])->post('https://api.xero.com/api.xro/2.0/Invoices', [
                    'Invoices' => [[
                        'InvoiceID' => $inv['InvoiceID'],
                        'Status'    => 'VOIDED'
                    ]]
                ]);
                $summary['voided']++;
            }
        }catch(\Exception $e){
            $summary['failed']++;
        }
    }

    // 🔥 CLEAR DB AGAR UI KOSONG
    DB::table('invoice_items')->truncate();
    DB::table('invoices')->truncate();

    return response()->json([
        'message' => 'VOID ALL SELESAI',
        'summary' => $summary
    ]);
}

}
