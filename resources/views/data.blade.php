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
<details><summary>Private CSV archive</summary><form action="/admin/data/export" method="post">@csrf
<select name="type"><option value="business">Business records</option>@if(auth()->user()->role==='owner')<option value="full">Full business and customer records</option>@endif</select>
<input type="password" name="password" required placeholder="Password"><input name="code" required placeholder="Fresh authenticator code"><button>Generate export</button></form></details>
@foreach(DB::table('data_runs')->latest('id')->limit(30)->get() as $run)
<article><b>#{{ $run->id }} · {{ $run->type }} · {{ $run->status }}</b><p>{{ $run->created_at }} UTC</p>
@if($run->type==='import' && $run->changes)
<details><summary>Review changes</summary>
@foreach(json_decode($run->changes) as $change)<p>{{ $change->sku }} · Stock {{ $change->before->stock }} → {{ $change->after->stock }} · ₹{{ $change->before->price/100 }} → ₹{{ $change->after->price/100 }}</p>@endforeach
@if(in_array($run->status,['preview','applied']))<form method="post" action="/admin/data/apply/{{ $run->id }}">@csrf<button name="action" value="{{ $run->status==='preview'?'apply':'rollback' }}">{{ $run->status==='preview'?'Apply changes':'Roll back' }}</button></form>@endif
</details>
@elseif($run->status==='ready' && $run->user_id===auth()->id() && now()->lt($run->expires))
<a href="/admin/data/download/{{ $run->id }}">Download ZIP</a>
@endif
</article>
@endforeach
