(()=>{
 const find=s=>document.querySelector(s), studio=find('.photo-stage'), dots=find('.positions')
 const slides=[['studio','GAMING','APEX GAMING RIGS'],['creator','CREATOR','CREATOR WORKSTATIONS'],['bespoke','CUSTOM','BESPOKE CUSTOM BUILDS']]
 const controls=studio.querySelector('.slides')
 const motion=matchMedia('(prefers-reduced-motion: reduce)')
 let index=0, timer, visible=false
 // Share the same photo selection between static cards and the rotating hero.
 function loadPhoto(img){
   const name=img.dataset.photo
   const light=document.documentElement.dataset.theme==='light'
   img.src=light ? (name==='apex'?'studio':name)+'-light.webp' : name+'.webp'
 }
 function refreshPhotos(){
   document.querySelectorAll('img[data-photo]').forEach(loadPhoto)
 }
 refreshPhotos()
 new MutationObserver(refreshPhotos).observe(document.documentElement,{attributes:true,attributeFilter:['data-theme']})

 // Reuse the site's pointer tracking. Include shopping rows created after navigation.
 const surfaces='.page-hero,.grid-cell,.commitment-banner,.policy-cell,.form-panel,.contact-sidebar,.philosophy-cell,.acc-trigger,.footer-newsletter,.footer-socials,.buildTitle,.bag,.choice,.line,#cards .card,.modal-body'
 function enableGlow(node){
   if(node.matches(surfaces))node.classList.add('glow-target')
   node.querySelectorAll(surfaces).forEach(el=>el.classList.add('glow-target'))
 }
 enableGlow(document.body)
 const additions=new MutationObserver(changes=>{
   for(const change of changes)for(const node of change.addedNodes){
     if(node.nodeType===1)enableGlow(node)
   }
 })
 document.querySelectorAll('#view-bag,#view-builder,#cards').forEach(el=>additions.observe(el,{childList:true,subtree:true}))
 function scheduleSlide(){
   clearTimeout(timer)
   if(visible && !motion.matches && !document.hidden) timer=setTimeout(()=>advance(1),10000)
 }
 function advance(direction){
   index=(index+direction+slides.length)%slides.length
   const [src,series,name]=slides[index]
   const img=studio.querySelector('img')
   img.dataset.photo=src
   loadPhoto(img)
   img.alt=name
   studio.querySelector('h2').textContent=name
   studio.querySelector('small').textContent='0'+(index+1)+' / '+series+' SERIES'
   studio.querySelector('.slides span').textContent='0'+(index+1)+' / 03'
   scheduleSlide()
 }
 controls.querySelectorAll('button').forEach((button,i)=>button.onclick=()=>advance(i?1:-1))
 motion.addEventListener('change',scheduleSlide)
 document.addEventListener('visibilitychange',scheduleSlide)
 new IntersectionObserver(([entry])=>{
   visible=entry.isIntersecting
   scheduleSlide()
 }).observe(studio)
 const menu=find('.shop-menu')
 if(menu){
  document.addEventListener('click',e=>{if(!e.target.closest('.shop-menu summary'))menu.open=false})
  document.addEventListener('keydown',e=>{if(e.key==='Escape')menu.open=false})
 }
 find('.quick-search')?.addEventListener('click',()=>requestAnimationFrame(()=>{find('#query')?.focus({preventScroll:true});find('#query')?.scrollIntoView({block:'center'})}))
 const scale=document.createElement('div')
 scale.className='scale'
 scale.setAttribute('aria-hidden','true')
 for(let n=0;n<=100;n++){
   const tick=document.createElement('i')
   if(n%5===0) tick.textContent=n
   scale.append(tick)
 }
 const marker=document.createElement('span')
 marker.className='readout'
 marker.setAttribute('aria-hidden','true')
 const reduced=matchMedia('(prefers-reduced-motion: reduce)')
 const header=find('.top-nav')
 const groups={
   home:[['.featured-grid','Rigs'],['.bento-strip','Benefits'],['.arch-section','Process'],['.split-section','Services']],
   builds:[['[data-build-id="01"]','Gaming'],['[data-build-id="02"]','Creator'],['[data-build-id="03"]','Custom'],['[data-build-id="04"]','AI']],
   catalog:[['.catalog-grid-view','Types'],['#query','Parts']],
   about:[['.grid-2','Mission'],['.commitment-banner','Values'],['.section-bar','Why us']],
   contact:[['#primaryUseTags','Request']],
   faqs:[['.policy-grid','Answers']],shipping:[['.policy-grid','Terms']],warranty:[['.policy-grid','Support']],guides:[['.grid-2','Brand']]
 }
 let entries=[],frame=0
 function track(){
   frame=0
   const max=Math.max(0,document.documentElement.scrollHeight-innerHeight)
   dots.hidden=max<2
   if(!max || !dots.clientHeight)return
   const ratio=Math.max(0,Math.min(1,scrollY/max))
   const h=dots.clientHeight
   const y=24+(h-48)*ratio
   const sep=Math.min(32,(h-42)/entries.length)
   const offset=header.offsetHeight+12
   const stops=entries.map(({node},i)=>i===0?0:i===entries.length-1?max:Math.min(max,scrollY+node.getBoundingClientRect().top-offset))
   // Reserve separate landing positions for sections sharing the last viewport.
   const gap=Math.min(128,max/(entries.length-1))
   for(let i=stops.length-2;i>0;i--)stops[i]=Math.max(i*gap,Math.min(stops[i],stops[i+1]-gap))
   entries.forEach((entry,i)=>entry.top=stops[i])
   let active=0
   if(ratio>=.999)active=entries.length-1
   else if(scrollY>1) stops.forEach((v,i)=>{if(v<max && v<=scrollY+2)active=i})
   marker.textContent=Math.round(ratio*100)+"%"
   marker.style.transform='translateY('+y+'px)'
   const step=Math.max(12,(h-48)/18)
   scale.style.setProperty('--step',step+'px')
   scale.style.transform='translateY('+(y-ratio*100*step)+'px)'
   let last=18-sep
   entries.forEach(({button},i)=>{
     const top=Math.min(h-18-sep*(entries.length-i-1),Math.max(last+sep,y+(stops[i]-scrollY)*.78))
     button.style.transform='translateY('+top+'px)'
     last=top
     if(i===active)button.setAttribute('aria-current','location')
     else button.removeAttribute('aria-current')
   })
 }
 function schedule(){if(!frame)frame=requestAnimationFrame(track)}
 function sections(){
   const page=find('.view-section.active')
   if(!page)return
   const route=page.id.slice(5)
   const targets=[[page,'Top'],...(groups[route]||[]).map(([sel,name])=>[page.querySelector(sel),name]),[find('.site-footer'),'Footer']]
   dots.replaceChildren(scale,marker)
   entries=targets.filter(([node])=>node).map(([node,name],i)=>{
     const button=document.createElement('button')
     button.type='button'
     button.textContent=name
     button.onclick=()=>window.scrollTo({top:entries[i].top || 0,behavior:reduced.matches?'instant':'smooth'})
     dots.append(button)
     return {node,button}
   })
   schedule()
 }
 document.addEventListener('page-change',sections)
 window.addEventListener('scroll',schedule,{passive:true})
 window.addEventListener('resize',schedule)
 new ResizeObserver(schedule).observe(find('.site-frame'))
 sections()
})()