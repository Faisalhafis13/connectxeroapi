<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Xero Invoice Dashboard</title>

    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <style>
* {
    box-sizing: border-box;
}

body {
    font-family: 'Inter', 'Segoe UI', system-ui, sans-serif;
    background: #f2f4f8;
    margin: 0;
    padding: 0;
    color: #1f2937;
}

/* CONTAINER */
.container {
    max-width: 1300px;
    margin: 40px auto;
    background: #ffffff;
    padding: 32px;
    border-radius: 20px;
    box-shadow: 0 20px 50px rgba(0,0,0,.08);
}

/* HEADER */
.top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 35px;
}

.brand h1 {
    margin: 0;
    font-size: 30px;
    color: #2563eb;
}

.brand span {
    font-size: 14px;
    color: #6b7280;
}

/* BUTTON */
.top-actions {
    display: flex;
    gap: 12px;
}

.btn {
    padding: 11px 20px;
    border-radius: 12px;
    font-weight: 600;
    cursor: pointer;
    border: none;
    transition: all .25s ease;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.btn-primary {
    background: linear-gradient(135deg, #2563eb, #1e40af);
    color: #fff;
}

.btn-danger {
    background: linear-gradient(135deg, #dc2626, #991b1b);
    color: #fff;
}

.btn-outline {
    background: #fff;
    color: #2563eb;
    border: 2px solid #2563eb;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 20px rgba(0,0,0,.15);
}

/* SECTION */
h2 {
    margin-top: 50px;
    font-size: 22px;
    color: #111827;
}

/* TABLE */
table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0 14px;
}

thead th {
    font-size: 13px;
    text-transform: uppercase;
    letter-spacing: .05em;
    color: #6b7280;
    padding: 12px 16px;
}

tbody tr {
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 8px 20px rgba(0,0,0,.05);
    transition: all .25s ease;
}

tbody tr:hover {
    transform: scale(1.01);
    box-shadow: 0 12px 30px rgba(0,0,0,.12);
}

tbody td {
    padding: 18px;
    vertical-align: top;
}

tbody tr td:first-child {
    border-radius: 16px 0 0 16px;
}

tbody tr td:last-child {
    border-radius: 0 16px 16px 0;
}

/* ACTIONS */
.actions button {
    margin-right: 6px;
    padding: 8px 14px;
    border-radius: 10px;
    font-weight: 600;
}

.btn-warning {
    background: #fde68a;
    color: #92400e;
}

/* DETAIL TOGGLE */
.item-toggle {
    display: inline-block;
    margin-top: 6px;
    font-size: 13px;
    font-weight: 600;
    color: #2563eb;
    cursor: pointer;
}

/* DETAIL ROW */
.detail-row {
    display: none;
}

.detail-row td {
    padding: 0;
}

/* DETAIL TABLE */
.detail-table {
    width: 100%;
    border-collapse: collapse;
    background: #f9fafb;
}

.detail-table th {
    background: #f3f4f6;
    font-size: 12px;
    text-transform: uppercase;
    color: #6b7280;
}

.detail-table th,
.detail-table td {
    padding: 12px;
    border: 1px solid #e5e7eb;
}

/* FORM */
form {
    margin-top: 24px;
    background: #f9fafb;
    padding: 26px;
    border-radius: 18px;
    box-shadow: inset 0 0 0 1px #e5e7eb;
}

.form-group {
    margin-bottom: 16px;
}

input {
    width: 100%;
    padding: 14px;
    border-radius: 12px;
    border: 1px solid #d1d5db;
    font-size: 14px;
}

input:focus {
    outline: none;
    border-color: #2563eb;
}

/* FOOTER */
.footer {
    margin-top: 60px;
    text-align: center;
    font-size: 12px;
    color: #9ca3af;
}

    </style>
</head>

<body>
<div class="container">

<div class="top-bar">
    <div class="brand">
        <h1>Xero Invoice</h1>
        <span>Invoice Management Dashboard</span>
    </div>

    <div class="top-actions">
        <a href="/login-xero" class="btn btn-outline">🔐 Connect Xero</a>
        <button id="send-bulk" class="btn btn-primary">🚀 Send 500</button>
        <button id="void-all" class="btn btn-danger">🗑 Void All</button>
    </div>
</div>

    <!-- TABLE -->
    <h2>📄 Daftar Invoice</h2>
    <table>
        <thead>
        <tr>
            <th>Invoice ID</th>
            <th>Customer</th>
            <th>Total</th>
            <th>Aksi</th>
        </tr>
        </thead>
        <tbody id="invoice-table"></tbody>
    </table>

    <!-- CREATE -->
    <h2>➕ Buat Invoice</h2>
    <form id="invoice-form">
        <div class="form-group"><input name="customer_name" placeholder="Customer Name" required></div>
        <div class="form-group"><input name="total" type="number" placeholder="Total" required></div>
        <button class="btn-primary">Create Invoice</button>
    </form>

    <!-- EDIT -->
    <h2 id="edit-title" style="display:none;">✏️ Edit Invoice</h2>
    <form id="edit-form" style="display:none;">
        <input type="hidden" id="edit-id">
        <div class="form-group"><input id="edit-customer" placeholder="Customer Name" required></div>
        <div class="form-group"><input id="edit-total" type="number" placeholder="Total" required></div>
        <button class="btn-warning">Update Invoice</button>
    </form>

    <div class="footer">Xero API Integration • Laravel</div>
</div>

<script>
const csrf = $('meta[name="csrf-token"]').attr('content');

/* LOAD TABLE */
function loadInvoices(){
    $.get('/api/invoices', res=>{
        let html = '';
res.Invoices?.forEach(inv=>{
    if(['VOIDED','DELETED'].includes(inv.Status)) return;

            // Main row
            html += `<tr>
                <td>${inv.InvoiceID}</td>
                <td>${inv.Contact?.Name??'-'} <br><span class="item-toggle" onclick="$(this).closest('tr').next('tr').toggle()">Detail</span></td>
                <td>${inv.Total}</td>
                <td class="actions">
                    <button class="btn-warning" onclick="editInvoice('${inv.InvoiceID}','${inv.Contact?.Name??''}','${inv.Total}')">Edit</button>
                    <button class="btn-delete" onclick="deleteInvoice('${inv.InvoiceID}')">Delete</button>
                </td>
            </tr>`;

            // Detail row
            let itemsHtml = '<table class="detail-table"><tr><th>Description</th><th>Qty</th><th>Unit Price</th><th>Amount</th></tr>';
            (inv.LineItems || []).forEach(item=>{
                itemsHtml += `<tr>
                    <td>${item.Description || '-'}</td>
                    <td>${item.Quantity || 0}</td>
                    <td>${item.UnitAmount || 0}</td>
                    <td>${(item.Quantity * item.UnitAmount) || 0}</td>
                </tr>`;
            });
            itemsHtml += '</table>';

            html += `<tr class="detail-row"><td colspan="4">${itemsHtml}</td></tr>`;
        });
        $('#invoice-table').html(html);
    });
}
loadInvoices();

/* CREATE INVOICE */
$('#invoice-form').submit(e=>{
    e.preventDefault();
    $.ajax({
        url:'/api/invoices',
        method:'POST',
        data:{
            customer_name:$('input[name=customer_name]').val(),
            total:$('input[name=total]').val(),
            _token:csrf
        },
        success:()=>{alert('Invoice berhasil dibuat'); loadInvoices(); e.target.reset();}
    });
});

/* EDIT */
function editInvoice(id,name,total){
    $('#edit-id').val(id);
    $('#edit-customer').val(name);
    $('#edit-total').val(total);
    $('#edit-form,#edit-title').show();
}
$('#edit-form').submit(e=>{
    e.preventDefault();
    $.ajax({
        url:`/api/invoices/${$('#edit-id').val()}`,
        method:'POST',
        data:{_method:'PUT',_token:csrf,customer_name:$('#edit-customer').val(),total:$('#edit-total').val()},
        success:()=>{alert('Invoice berhasil diupdate'); $('#edit-form,#edit-title').hide(); loadInvoices();}
    });
});

/* DELETE */
function deleteInvoice(id){
    if(!confirm('Yakin mau hapus invoice ini?')) return;
    $.ajax({
        url:`/api/invoices/${id}`,
        method:'POST',
        data:{_method:'DELETE',_token:csrf},
        success:(res)=>{alert(res.message); loadInvoices();},
        error:(xhr)=>{console.log(xhr);}
    });
}

/* SEND 500 BATCH INVOICE */
$('#send-bulk').click(async function(){
    const totalInvoices=500, batchSize=50, delayMs=1000;
    let allInvoices=[];

    for(let i=1;i<=totalInvoices;i++){
        let items=[], itemCount=Math.floor(Math.random()*3)+3;
        for(let j=1;j<=itemCount;j++){
            items.push({
                Description:'Item '+j,
                Quantity:1,
                UnitAmount:Math.floor(Math.random()*100000)+10000,
                AccountCode:'200'
            });
        }
        allInvoices.push({
            customer_name:'Customer '+i,
            total: items.reduce((a,b)=>a+b.UnitAmount,0),
            LineItems: items,
            Date:new Date().toISOString().slice(0,10),
            DueDate:new Date(Date.now()+3*24*60*60*1000).toISOString().slice(0,10)
        });
    }

    for(let start=0; start<totalInvoices; start+=batchSize){
        const batch = allInvoices.slice(start,start+batchSize);
        console.log(`Kirim batch ${start/batchSize+1} (${batch.length} invoice)`);
        for(let inv of batch){
            try{
                await $.post('/api/invoices/bulk',{invoice:inv,_token:csrf});
                console.log('Invoice dikirim:',inv.customer_name);
            }catch(err){console.error('Gagal kirim:',inv.customer_name,err.responseText);}
            await new Promise(r=>setTimeout(r,delayMs));
        }
    }

    alert('Semua batch selesai dikirim!');
    loadInvoices();
});

$('#void-all').click(async function(){
    if(!confirm('Yakin hapus SEMUA invoice?')) return;

    $(this).prop('disabled',true).text('⏳ Processing...');

    try{
        const res = await $.post('/api/invoices/void-all',{_token:csrf});
        alert(
            `SELESAI\nDraft deleted: ${res.summary.deleted_draft}\nVoided: ${res.summary.voided}`
        );

        // 🔥 PAKSA UI KOSONG
        $('#invoice-table').html('');
    }catch(e){
        alert('Gagal');
    }finally{
        $(this).prop('disabled',false).text('⚠️ VOID Semua Invoice');
    }
});
</script>
</body>
</html>
