<article><h2>Catalogue updates</h2>
<p>Upload an XLSX workbook. Use the first sheet with headers <b>sku</b>, <b>price</b> in rupees and <b>stock</b>. When sku is blank, append manufacturer, part_number and revision columns. The exact part number must identify one variant. Leave unchanged cells empty. Review the proposed changes below before applying them.</p>
<form id="upload">@csrf<input type="file" accept=".xlsx" required><button>Preview workbook</button> <output></output></form>
</article>
<script src="/panel/assets/exceljs.min.js"></script>
<script>
document.querySelector('#upload').onsubmit=async function(e){
 e.preventDefault();const file=this.querySelector('[type=file]').files[0],out=this.querySelector('output');
 try{
 if(file.size>4000000)throw Error('Choose a workbook under 4 MB.');
 const wb=new ExcelJS.Workbook();await wb.xlsx.load(await file.arrayBuffer());const sheet=wb.worksheets[0];
 if(sheet.rowCount>1001||!['sku,price,stock','sku,price,stock,manufacturer,part_number,revision'].includes(sheet.getRow(1).values.slice(1).join(',')))throw Error('Check headers and the 1,000-row limit.');
 const rows=[];sheet.eachRow((row,i)=>{if(i!==1)rows.push({sku:row.getCell(1).value,price:row.getCell(2).value,stock:row.getCell(3).value,manufacturer:row.getCell(4).value,part_number:row.getCell(5).value,revision:row.getCell(6).value})});
 const response=await fetch('/admin/data/preview',{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':this.elements._token.value},body:JSON.stringify({rows})});
 const result=await response.json();if(!response.ok)throw Error(result.message);location.reload();
 }catch(err){out.textContent=err.message}
}
</script>

<x-sheet id="export-drawer" title="Export archive" subtitle="Creates a private, password-protected ZIP of CSV files. It stays available to you for a short time." action="/admin/data/export" submit="Generate export">
<label>What to include</label>
<div class="segment-radios"><label><input type="radio" name="type" value="business" checked> Business records</label>@if(auth()->user()->role==='owner')<label><input type="radio" name="type" value="full"> Business + customer records</label>@endif</div>
<label>Your password<input type="password" name="password" required autocomplete="current-password"></label>
<label>Fresh authenticator code<input name="code" required inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code"></label>
</x-sheet>

@php($runs = DB::table('data_runs')->latest('id')->limit(30)->get())
<article class="card">
<div class="card-head"><div><h2>Imports &amp; exports</h2><p class="hint">Last 30 runs.</p></div><span class="count">{{ $runs->count() }}</span></div>
<div class="scroll"><table class="records"><thead><tr><th>Run</th><th>Type</th><th>Status</th><th>Created (UTC)</th><th></th></tr></thead><tbody>
@forelse($runs as $run)
<tr><td data-heading="Run">#{{ $run->id }}</td><td data-heading="Type">{{ ucfirst($run->type) }}</td><td data-heading="Status"><span class="badge {{ in_array($run->status, ['applied', 'ready']) ? 'green' : (in_array($run->status, ['preview', 'queued']) ? 'blue' : 'orange') }}">{{ ucfirst($run->status) }}</span></td><td data-heading="Created (UTC)">{{ $run->created_at }}</td>
<td>@if($run->type==='import' && $run->changes)<button type="button" class="small ghost" data-open="run-{{ $run->id }}">@include('admin-icon', ['name' => 'eye', 'size' => 14]) Review changes</button>
@elseif($run->status==='ready' && $run->user_id===auth()->id() && now()->lt($run->expires))<a class="btn small" href="/admin/data/download/{{ $run->id }}">@include('admin-icon', ['name' => 'download', 'size' => 14]) Download ZIP</a>@endif</td></tr>
@empty<tr><td colspan="5" class="empty">No imports or exports yet.</td></tr>@endforelse
</tbody></table></div></article>

@foreach($runs as $run)
@continue(! ($run->type==='import' && $run->changes))
@php($changes = json_decode($run->changes))
<x-sheet id="run-{{ $run->id }}" kind="modal" title="Import #{{ $run->id }} · {{ count($changes) }} changes" subtitle="Check every stock and price change before applying. Applied imports can be rolled back.">
<table class="spec-table"><thead><tr><th>SKU</th><th>Stock</th><th>Price</th></tr></thead><tbody>
@foreach($changes as $change)<tr><td><b>{{ $change->sku }}</b></td><td>{{ $change->before->stock }} → {{ $change->after->stock }}</td><td>₹{{ $change->before->price/100 }} → ₹{{ $change->after->price/100 }}</td></tr>@endforeach
</tbody></table>
<x-slot:footer>
<button type="button" class="ghost" data-close>Close</button>
@if(in_array($run->status,['preview','applied']))<form method="post" action="/admin/data/apply/{{ $run->id }}">@csrf<button class="yellow" name="action" value="{{ $run->status==='preview'?'apply':'rollback' }}">{{ $run->status==='preview'?'Apply changes':'Roll back' }}</button></form>@endif
</x-slot:footer>
</x-sheet>
@endforeach
