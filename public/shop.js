'use strict';
const $=s=>document.querySelector(s), modal=$('#modal'), content=$('#content');
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const icon=n=>'<svg aria-hidden="true"><use href="#'+n+'"/></svg>';
const money=p=>'₹'+(p/100).toLocaleString('en-IN',{maximumFractionDigits:2});
const prices=p=>'<div class="prices"><strong>'+money(p.price)+'</strong>'+(p.price<p.regular?'<s>'+money(p.regular)+'</s>':'')+'</div>';
const stock=p=>'<span class="availability '+(!p.purchasable?'out':p.label==='In Stock'?'':'low')+'">'+esc(p.label)+'</span>';
const stars=p=>p.reviews.length?p.reviews.reduce((s,r)=>s+Number(r.rating),0)/p.reviews.length:0;
const find=id=>items.find(p=>p.id===Number(id));
let category=0, filters={}, selectedItems=[], pageLimit=48, timer;
const demo=false;
try{selectedItems=JSON.parse(sessionStorage.getItem('compare')||'[]').filter(id=>find(id)).slice(0,4)}catch{}
function notify(text){clearTimeout(timer);$('#toast').textContent=text;$('#toast').hidden=false;timer=setTimeout(()=>$('#toast').hidden=true,3300)}
function show(html,slim=false){content.innerHTML=html;modal.classList.toggle('slim',slim);if(!modal.open)modal.showModal();modal.scrollTop=0}
$('#modal .close').onclick=()=>modal.close();
modal.onclick=e=>{if(e.target===modal){
 const box=modal.getBoundingClientRect();
 if(e.clientX<box.left||e.clientX>box.right||e.clientY<box.top||e.clientY>box.bottom)modal.close()
}};
function render(){
 const icons={'Graphics cards':'gpu','Processors':'cpu','Motherboards':'board','Memory':'ram','Storage':'drive','Cooling':'fan'};
 $('#categories').innerHTML=[{id:0,name:'All'},...groups].map(g=>'<button data-category="'+g.id+'" aria-pressed="'+(g.id===category)+'" class="'+(g.id===category?'current':'')+'">'+icon(g.id?icons[g.name]||'grid':'grid')+esc(g.name)+'</button>').join('');
 const q=$('#query').value.trim().toLowerCase();
 let list=items.filter(p=>(!category||p.categoryId===category)&&(!filters.brand||p.brand===filters.brand)&&(!filters.stock||p.purchasable)&&(!filters.min||p.price>=filters.min*100)&&(!filters.max||p.price<=filters.max*100));
 const sort=$('#sort').value;
 const discPct=p=>p.regular>p.price?(1-p.price/p.regular):0;
 const sorters={low:(a,b)=>a.price-b.price,high:(a,b)=>b.price-a.price,deals:(a,b)=>discPct(b)-discPct(a)||a.price-b.price,rating:(a,b)=>stars(b)-stars(a),az:(a,b)=>a.name.localeCompare(b.name)};
 if(q&&window.GenZSearch){list=window.GenZSearch.search(list,q);if(sort!=='low'&&sort!=='featured'&&sorters[sort])list.sort(sorters[sort])}
 else if(sort!=='featured'&&sorters[sort])list.sort(sorters[sort]);
 $('#count').textContent=selectedItems.length;
 const num=Object.values(filters).filter(Boolean).length;
 $('#applied').textContent=num?'('+num+')':'';
 $('#summary').hidden=!(q||num||category);
 $('#summary').innerHTML=list.length+' result'+(list.length===1?'':'s')+' <button data-reset>Clear all</button>';
 const shown=list.slice(0,pageLimit), remaining=list.length-shown.length;
 $('#cards').innerHTML=(shown.map(p=>{
 const discount=Math.round((1-p.price/p.regular)*100), chosen=selectedItems.includes(p.id);
 const nm=q&&window.GenZSearch?window.GenZSearch.highlight(esc(p.name),q):esc(p.name);
 const opt=q&&window.GenZSearch?window.GenZSearch.highlight(esc(p.option),q):esc(p.option);
 return '<article class="card">'+(discount?'<span class="discount">'+discount+'% off</span>':'')+
 '<button class="pin '+(chosen?'current':'')+'" aria-label="Compare '+esc(p.name)+'" aria-pressed="'+chosen+'" title="Compare" data-pin="'+p.id+'">'+icon(chosen?'check':'compare')+'</button>'+
 '<button class="pic" data-detail="'+p.id+'"><img loading="lazy" alt="'+esc(p.name)+'" src="'+esc(p.image)+'"></button><div class="copy"><span class="brand">'+esc(p.brand)+'</span><button class="name" data-detail="'+p.id+'">'+nm+'</button><span class="option">'+opt+(stars(p)?' · ★ '+stars(p).toFixed(1):'')+'</span>'+prices(p)+stock(p)+'<div class="buy" data-buy="'+p.id+'"></div></div></article>';
 }).join('')+(remaining>0?'<div class="empty" style="padding:28px;text-align:center"><button type="button" class="primary" data-load-more>Show more components ('+remaining+' remaining)</button></div>':''))||'<div class="empty"><h2>'+(items.length?'No matching components':'Catalogue coming soon')+'</h2><p>'+(items.length?'Try another keyword or remove a filter.':'Products will appear here when published.')+'</p>'+(items.length?'<button class="primary" data-reset>Clear filters</button>':'')+'</div>';
}
function toggle(id){
 const p=find(id);
 if(selectedItems.includes(id))selectedItems=selectedItems.filter(n=>n!==id);
 else{
 if(selectedItems.length===4)return notify('Compare up to four variants.');
 if(selectedItems.length&&find(selectedItems[0]).categoryId!==p.categoryId)return notify('Choose another item in '+find(selectedItems[0]).category+' or clear Compare.');
 selectedItems.push(id);
 notify('Added to Compare');
 }
 try{sessionStorage.setItem('compare',JSON.stringify(selectedItems))}catch{}
 render();
}
function compare(){
 const rows=selectedItems.map(find), keys=Array.from(new Set(rows.flatMap(p=>Object.keys(p.specs))));
 const fields=['Price','Availability','Variant',...keys];
 const values=p=>[money(p.price),p.label,p.option,...keys.map(k=>p.specs[k]??'Not provided')];
 show('<h2>Compare components</h2>'+(rows.length?'<label class="check"><input type="checkbox" id="diff"> Differences only</label><div class="scroll"><table class="compare"><tr><th>'+esc(rows[0].category)+'</th>'+rows.map(p=>'<td><img src="'+esc(p.image)+'" alt=""><b>'+esc(p.name)+'</b><br><button data-remove="'+p.id+'">Remove</button></td>').join('')+'</tr>'+fields.map((k,i)=>'<tr class="'+(new Set(rows.map(p=>String(values(p)[i]))).size===1?'same':'')+'"><th>'+esc(k)+'</th>'+rows.map(p=>'<td>'+esc(values(p)[i])+'</td>').join('')+'</tr>').join('')+'</table></div>':'<p>Select the comparison icon on two or more items in the same category.</p>')+'<button class="primary" data-more>Browse '+esc(rows[0]?.category||'components')+'</button>');
 if($('#diff'))$('#diff').onchange=e=>content.querySelectorAll('.same').forEach(tr=>tr.hidden=e.target.checked);
}
function detail(id){
 const p=find(id);if(!p)return;
 const variants=items.filter(v=>v.product===p.product);
 show('<div class="detail"><img src="'+esc(p.image)+'" alt="'+esc(p.name)+'"><div><span class="brand">'+esc([p.brand,p.sku,p.partNumber,p.model,p.revision].filter(Boolean).join(' · '))+'</span><h2>'+esc(p.name)+'</h2>'+prices(p)+stock(p)+'<div class="buy" data-buy="'+p.id+'"></div><p>'+esc(p.description)+'</p><div class="variants">'+variants.map(v=>'<button data-detail="'+v.id+'" class="secondary '+(v.id===id?'current':'')+'">'+esc(v.option)+'</button>').join('')+'</div>'+
 (p.purchasable?'<button class="primary" data-compare-detail="'+p.id+'">'+icon('compare')+(selectedItems.includes(id)?'View comparison':'Add to compare')+'</button>':'<form data-url="/restock/'+p.id+'"><label>Email<input required type="email" name="email" autocomplete="email"></label><label class="check"><input type="checkbox" name="consent" required> Email me when this variant is back in stock. I can unsubscribe anytime.</label><button class="primary">Notify me</button><output></output></form>')+'</div></div>'+
 '<h3>Specifications</h3><table>'+Object.entries(p.specs).map(([k,v])=>'<tr><th>'+esc(k)+'</th><td>'+esc(v)+'</td></tr>').join('')+'</table><h3>Customer reviews ('+p.reviews.length+')</h3>'+
 (p.reviews.map(r=>'<div class="review"><strong>'+'★'.repeat(r.rating)+'</strong> · Verified purchase<p>'+esc(r.body)+'</p></div>').join('')||'<p>No published reviews yet.</p>')+
 '<details><summary>Review a verified purchase</summary><p>Sign in with the account used for your completed order. Edits return to moderation.</p><form data-url="/reviews/'+p.product+'"><select aria-label="Rating" name="rating">'+[5,4,3,2,1].map(n=>'<option value="'+n+'">'+n+' stars</option>').join('')+'</select><textarea name="body" aria-label="Review" placeholder="How did this component perform?" required minlength="3" maxlength="1500"></textarea><button class="primary">Submit review</button><output></output></form></details>');
}
$('#filter').onclick=()=>show('<h2>Filters</h2><form id="filterForm"><label>Brand<select name="brand"><option value="">All brands</option>'+Array.from(new Set(items.map(p=>p.brand))).sort().map(b=>'<option '+(filters.brand===b?'selected':'')+'>'+esc(b)+'</option>').join('')+'</select></label><label>Minimum price (₹)<input type="number" min="0" name="min" value="'+esc(filters.min)+'"></label><label>Maximum price (₹)<input type="number" min="0" name="max" value="'+esc(filters.max)+'"></label><label class="check"><input type="checkbox" name="stock" '+(filters.stock?'checked':'')+'> In stock only</label><button class="primary">Apply filters</button><button type="button" data-reset>Clear all</button><output></output></form>',true);
content.onsubmit=async e=>{
 e.preventDefault();const form=e.target, data=new FormData(form), out=form.querySelector('output');
 if(form.id==='filterForm'){
 if(data.get('max')&&Number(data.get('min'))>Number(data.get('max'))){out.textContent='Check the price range.';return}
 filters=Object.fromEntries(data);pageLimit=48;modal.close();render();return;
 }
 if(demo){out.textContent='This client preview does not submit personal details.';return}
 const button=form.querySelector('button');button.disabled=true;
 try{
 const res=await fetch(form.dataset.url,{method:'POST',body:data,headers:{Accept:'application/json','X-CSRF-TOKEN':$('meta[name=csrf-token]').content}});
 if(res.ok){form.reset();out.textContent=form.dataset.url.startsWith('/restock')?'You’re subscribed to this variant.':'Review submitted for moderation.';return}
 out.textContent=({401:'Sign in to your account first.',403:'A completed purchase is required.',409:'Availability changed. Refresh the page.',429:'Please wait before trying again.'})[res.status]||'Check your details and try again.';
 }catch{out.textContent='Connection unavailable. Try again later.'}finally{button.disabled=false}
};
function browse(id=0){category=id;filters={};pageLimit=48;$('#query').value='';if($('#sort').value==='deals')$('#sort').value='low';modal.close();render();$('#shop').scrollIntoView()}
window.genzOpenProduct=detail;
window.genzBrowseCatalog=function(opts={}){
 const grp=opts.categoryName?groups.find(g=>g.name.toLowerCase()===String(opts.categoryName).toLowerCase()):null;
 category=grp?grp.id:0;
 filters={};
 pageLimit=48;
 let q=opts.query||'';
 if(q&&opts.fallbackCategory){
  const pool=category?items.filter(p=>p.categoryId===category):items;
  const matched=window.GenZSearch?window.GenZSearch.search(pool,q):pool.filter(p=>p.name.toLowerCase().includes(q.toLowerCase()));
  if(!matched.length){
   const fb=groups.find(g=>g.name.toLowerCase()===String(opts.fallbackCategory).toLowerCase());
   category=fb?fb.id:0;
   q='';
  }
 }
 $('#query').value=q;
 $('#sort').value=opts.deals?'deals':'low';
 modal.close();
 render();
 setTimeout(()=>$('#shop')?.scrollIntoView({behavior:'smooth',block:'start'}),40);
};
document.addEventListener('click',e=>{
 const b=e.target.closest('button');if(!b)return;const d=b.dataset;
 if('reset' in d)browse();
 if('loadMore' in d){pageLimit+=48;render();return}
 if('category' in d){category=Number(d.category);pageLimit=48;render();$('#categories .current').scrollIntoView({block:'nearest',inline:'nearest'})}
 if(d.pin)toggle(+d.pin);
 if(d.detail)detail(+d.detail);
 if(d.remove){toggle(+d.remove);compare()}
 if(d.compareDetail){if(!selectedItems.includes(+d.compareDetail))toggle(+d.compareDetail);if(selectedItems.includes(+d.compareDetail))compare();else{modal.close()}}
 if('more' in d){document.dispatchEvent(new CustomEvent('shop-route',{detail:'catalog'}));browse(find(selectedItems[0])?.categoryId)}
});
if(offers.length){
 const list=document.createElement('div');list.style.cssText='display:flex;gap:14px;overflow:auto;margin:18px 0';
 list.innerHTML=offers.map(o=>'<article style="min-width:260px;max-width:420px;padding:20px;border:1px solid #8886;border-radius:15px"><small>BUNDLE · SAVE '+money(o.saving)+'</small><h3>'+esc(o.name)+'</h3><p>'+esc(o.description)+'</p><p>'+o.parts.map(esc).join(' · ')+'</p><button class="primary" data-do="bundle" data-id="'+o.id+'" '+(o.available?'':'disabled')+'>'+money(o.price)+(o.available?' · Add bundle':' · Unavailable')+'</button></article>').join('');
 $('#categories').before(list)
}
$('#query').oninput=()=>{pageLimit=48;render()};
$('#query').addEventListener('keydown',e=>{if(e.key==='Escape'&&$('#query').value){e.preventDefault();$('#query').value='';pageLimit=48;render()}});
$('#sort').onchange=()=>{pageLimit=48;render()};$('#compareBtn').onclick=compare;
document.addEventListener('keydown',e=>{if(e.key==='/'&&!modal.open&&$('#view-catalog').classList.contains('active')&&e.target!==$('#query')){e.preventDefault();$('#query').focus()}});
document.addEventListener('product', e => detail(e.detail));
if(demo) $('#shop a').onclick=e=>{e.preventDefault();notify('Sign-in is available in the Laravel app.')};
render();
if(initial){document.dispatchEvent(new CustomEvent('shop-route',{detail:'catalog'}));detail(initial);}
