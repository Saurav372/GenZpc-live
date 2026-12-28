<article><h2>Accountant workbook</h2><p>Order dates in India · up to three months. Includes all statuses. Item GST excludes freight. Use recorded Tally invoices for filing.</p>
<form id="workbook" method="post" action="/admin/reports">@csrf
<div class="fields"><label>From<input type="date" name="from" required value="{{ now('Asia/Kolkata')->startOfMonth()->toDateString() }}"></label>
<label>Through<input type="date" name="to" required value="{{ now('Asia/Kolkata')->toDateString() }}"></label></div>
<button>Download Excel workbook</button> <output></output></form></article>
<script src="/panel/assets/exceljs.min.js"></script>
<script>
document.getElementById('workbook').onsubmit=async function(event){
 event.preventDefault();const message=this.querySelector('output'),button=this.querySelector('button');button.disabled=true;
 try{
 const result=await fetch(this.action,{method:'POST',body:new FormData(this),headers:{Accept:'application/json'}});
 const data=await result.json();if(!result.ok)throw Error(data.message||'Export unavailable');
 const book=new ExcelJS.Workbook();
 for(const [name,rows] of Object.entries(data)){
 const sheet=book.addWorksheet(name,{views:[{state:'frozen',ySplit:1}]});sheet.addRows(rows);
 sheet.getRow(1).eachCell(cell=>{cell.font={bold:true,color:{argb:'FFFFDA20'}};cell.fill={type:'pattern',pattern:'solid',fgColor:{argb:'FF18191D'}}});
 sheet.columns.forEach((col,i)=>{col.width=Math.min(45,Math.max(15,...rows.slice(0,250).map(r=>String(r[i]??'').length+3)));if(rows[0][i].endsWith('INR'))col.numFmt='#,##0.00'});
 sheet.autoFilter={from:{row:1,column:1},to:{row:1,column:rows[0].length}};
 }
 const link=document.createElement('a');link.download='GENZPC-'+this.elements.from.value+'-'+this.elements.to.value+'.xlsx';
 link.href=URL.createObjectURL(new Blob([await book.xlsx.writeBuffer()]));link.click();setTimeout(()=>URL.revokeObjectURL(link.href),2000);message.textContent='Workbook generated.';
 }catch(e){message.textContent=e.message}finally{button.disabled=false}
};
</script>
