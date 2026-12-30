(()=>{
 const root=document.documentElement
 const find=s=>document.querySelector(s), studio=find('.photo-stage'), dots=find('.positions')
 const slides=[['studio','GAMING','APEX GAMING RIGS'],['creator','CREATOR','CREATOR WORKSTATIONS'],['bespoke','CUSTOM','BESPOKE CUSTOM BUILDS']]
 const controls=studio?.querySelector('.slides')
 const motion=matchMedia('(prefers-reduced-motion: reduce)')
 let index=0, timer, visible=false

 // Share the same photo selection between static cards and the rotating hero.
 function loadPhoto(img){
   const name=img.dataset.photo
   const light=root.dataset.theme==='light'
   img.src=light ? (name==='apex'?'studio':name)+'-light.webp' : name+'.webp'
 }
 function refreshPhotos(){
   document.querySelectorAll('img[data-photo]').forEach(loadPhoto)
 }
 refreshPhotos()
 new MutationObserver(refreshPhotos).observe(root,{attributes:true,attributeFilter:['data-theme']})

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
   if(!studio)return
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
 if(studio && controls){
   controls.querySelectorAll('button').forEach((button,i)=>button.onclick=()=>advance(i?1:-1))
   motion.addEventListener('change',scheduleSlide)
   document.addEventListener('visibilitychange',scheduleSlide)
   new IntersectionObserver(([entry])=>{
     visible=entry.isIntersecting
     scheduleSlide()
   }).observe(studio)
 }

 const menu=find('.shop-menu')
 if(menu){
   document.addEventListener('click',e=>{if(!e.target.closest('.shop-menu summary'))menu.open=false})
   document.addEventListener('keydown',e=>{if(e.key==='Escape')menu.open=false})
 }
 find('.quick-search')?.addEventListener('click',()=>requestAnimationFrame(()=>{find('#query')?.focus({preventScroll:true});find('#query')?.scrollIntoView({block:'center'})}))

 // INTERACTIVE RULER SCROLLBAR (GetArtCraft-style 101-tick scale + odometer + magnetic hover + drag scrub)
 if(!dots)return

 const PAD=22
 const CLEAR=22
 const desktopMq=matchMedia('(min-width: 981px)')
 const header=find('.top-nav')
 const announce=find('#announceBar')

 // Accessible scrollbar track
 const trackEl=document.createElement('div')
 trackEl.className='ruler-track'
 trackEl.tabIndex=0
 trackEl.setAttribute('role','scrollbar')
 trackEl.setAttribute('aria-controls','siteMain')
 trackEl.setAttribute('aria-orientation','vertical')
 trackEl.setAttribute('aria-valuemin','0')
 trackEl.setAttribute('aria-valuemax','100')
 trackEl.setAttribute('aria-valuenow','0')
 trackEl.setAttribute('aria-label','Page scroll ruler')

 const hoverLine=document.createElement('span')
 hoverLine.className='ruler-hover-line'
 hoverLine.setAttribute('aria-hidden','true')

 // Clipped 101-tick moving scale (0..100, major every 5%)
 const clip=document.createElement('div')
 clip.className='ruler-clip'
 clip.setAttribute('aria-hidden','true')
 const scale=document.createElement('div')
 scale.className='scale'
 const ticks=[]
 for(let n=0;n<=100;n++){
   const tick=document.createElement('i')
   const major=n%5===0
   if(major){
     tick.className='is-major'
     const num=document.createElement('span')
     num.className='tick-num'
     num.textContent=String(n)
     tick.append(num)
   }
   const bar=document.createElement('b')
   bar.className='tick-bar'
   tick.append(bar)
   scale.append(tick)
   ticks.push({el:tick,major,mag:0})
 }
 clip.append(scale)

 // 3-column rolling odometer counter (0% .. 100%)
 const marker=document.createElement('span')
 marker.className='readout'
 marker.setAttribute('aria-hidden','true')
 const odoWrap=document.createElement('span')
 odoWrap.className='odo-wrap'
 const reels=[0,1,2].map(()=>{
   const col=document.createElement('span')
   col.className='odo-col'
   const strip=document.createElement('span')
   strip.className='odo-strip'
   for(let d=0;d<=9;d++){
     const cell=document.createElement('span')
     cell.textContent=String(d)
     strip.append(cell)
   }
   col.append(strip)
   odoWrap.append(col)
   return {col,strip,digit:-1,hidden:false}
 })
 const pctSign=document.createElement('span')
 pctSign.className='odo-pct'
 pctSign.textContent='%'
 odoWrap.append(pctSign)
 marker.append(odoWrap)

 let lastPct=-1
 function setOdometer(pct){
   if(pct===lastPct)return
   lastPct=pct
   const c=Math.max(0,Math.min(100,pct))
   const hDig=Math.floor(c/100)
   const tDig=Math.floor((c%100)/10)
   const oDig=c%10
   const vals=[hDig,tDig,oDig]
   const hide=[c<100,c<10,false]
   for(let i=0;i<3;i++){
     if(reels[i].hidden!==hide[i]){
       reels[i].hidden=hide[i]
       reels[i].col.classList.toggle('is-hidden',hide[i])
     }
     if(reels[i].digit!==vals[i]){
       reels[i].digit=vals[i]
       reels[i].strip.style.setProperty('--d',String(vals[i]))
     }
   }
 }

 const groups={
   home:[
     ['HOME',null],
     ['FEATURED PCS','.featured-grid'],
     ['WHY GENZPC','.bento-strip'],
     ['HOW IT WORKS','.arch-section'],
     ['SERVICES','.split-section'],
     ['CONTACT','@footer']
   ],
   builds:[
     ['PREBUILDS',null],
     ['GAMING','[data-build-id="01"]'],
     ['CREATOR','[data-build-id="02"]'],
     ['CUSTOM','[data-build-id="03"]'],
     ['WORKSTATION','[data-build-id="04"]'],
     ['CONTACT','@footer']
   ],
   catalog:[
     ['CATALOG',null],
     ['CATEGORIES','.catalog-grid-view'],
     ['HARDWARE','#query'],
     ['CONTACT','@footer']
   ],
   about:[
     ['ABOUT',null],
     ['MISSION','.grid-2'],
     ['VALUES','.commitment-banner'],
     ['WHY GENZPC','.section-bar'],
     ['CONTACT','@footer']
   ],
   contact:[
     ['INQUIRY',null],
     ['CUSTOM SPEC','#primaryUseTags'],
     ['CONTACT','@footer']
   ],
   faqs:[['FAQS',null],['ANSWERS','.policy-grid'],['CONTACT','@footer']],
   shipping:[['POLICIES',null],['TERMS','.policy-grid'],['CONTACT','@footer']],
   warranty:[['WARRANTY',null],['SUPPORT','.policy-grid'],['CONTACT','@footer']],
   guides:[['GUIDES',null],['BRAND','.grid-2'],['CONTACT','@footer']]
 }

 let entries=[]
 let stops=[]
 let maxScroll=0
 let targetScroll=window.scrollY
 let smoothScroll=window.scrollY
 let isDragging=false
 let dirtyLayout=true
 let rafId=0
 let hoverY=-1
 let hoverActive=false

 function syncRulerTop(){
   const annH=(announce && !announce.hidden)?announce.offsetHeight:0
   const navH=header?header.offsetHeight:66
   const topPx=Math.max(56,annH+navH)
   dots.style.setProperty('--ruler-top',topPx+'px')
 }

 function measureStops(){
   dirtyLayout=false
   syncRulerTop()
   maxScroll=Math.max(0,root.scrollHeight-window.innerHeight)
   const shouldShow=maxScroll>=4 && desktopMq.matches
   dots.hidden=!shouldShow
   root.classList.toggle('has-ruler-scroll',shouldShow)
   if(!shouldShow)return

   const offset=(header?header.offsetHeight:66)+12
   stops=entries.map(({node},i)=>{
     if(i===0)return 0
     if(i===entries.length-1)return maxScroll
     const raw=window.scrollY+node.getBoundingClientRect().top-offset
     return Math.max(0,Math.min(maxScroll,raw))
   })
   if(entries.length>2){
     const minGap=Math.min(110,maxScroll/(entries.length-1))
     for(let i=stops.length-2;i>0;i--){
       stops[i]=Math.max(i*minGap,Math.min(stops[i],stops[i+1]-minGap))
     }
   }
   entries.forEach((entry,i)=>{entry.top=stops[i]})
 }

 // Solve non-overlapping label positions partitioned strictly outside [y - CLEAR, y + CLEAR]
 function placeSectionLabels(h,y,scrollVal,activeIdx){
   const n=entries.length
   if(!n)return
   const topBound=13
   const botBound=h-13
   const sep=Math.min(22,Math.max(16,(botBound-topBound-CLEAR*2-8)/Math.max(1,n)))

   let upperEnd=activeIdx
   const maxUpperFit=Math.max(0,Math.floor((y-CLEAR-topBound)/sep)+1)
   if(y-CLEAR<topBound){
     upperEnd=-1
   }else if(upperEnd+1>maxUpperFit){
     upperEnd=maxUpperFit-1
   }

   let lowerCount=n-1-upperEnd
   const maxLowerFit=Math.max(0,Math.floor((botBound-(y+CLEAR))/sep)+1)
   if(y+CLEAR>botBound){
     upperEnd=n-1
     lowerCount=0
   }else if(lowerCount>maxLowerFit){
     const spill=lowerCount-maxLowerFit
     upperEnd=Math.min(n-1,upperEnd+spill)
   }

   const pos=new Array(n)

   // Upper group: indices [0 .. upperEnd] inside [topBound, y - CLEAR]
   if(upperEnd>=0){
     const uMax=Math.max(topBound,y-CLEAR)
     for(let i=0;i<=upperEnd;i++){
       const desired=y+(stops[i]-scrollVal)*0.42
       const prev=i===0?topBound:pos[i-1]+sep
       pos[i]=Math.max(prev,Math.min(uMax-(upperEnd-i)*sep,desired))
     }
     for(let i=upperEnd;i>=0;i--){
       const next=i===upperEnd?uMax:pos[i+1]-sep
       if(pos[i]>next)pos[i]=Math.max(topBound,next)
     }
   }

   // Lower group: indices [upperEnd + 1 .. n - 1] inside [y + CLEAR, botBound]
   if(upperEnd<n-1){
     const lMin=Math.min(botBound,y+CLEAR)
     for(let i=upperEnd+1;i<n;i++){
       const desired=y+(stops[i]-scrollVal)*0.42
       const prev=i===upperEnd+1?lMin:pos[i-1]+sep
       pos[i]=Math.max(prev,Math.min(botBound-(n-1-i)*sep,desired))
     }
     for(let i=n-1;i>upperEnd;i--){
       const next=i===n-1?botBound:pos[i+1]-sep
       if(pos[i]>next)pos[i]=Math.max(lMin,next)
     }
   }

   entries.forEach(({button},i)=>{
     button.style.transform='translate3d(0,'+pos[i].toFixed(2)+'px,0)'
     if(i===activeIdx)button.setAttribute('aria-current','location')
     else button.removeAttribute('aria-current')
   })
 }

 function renderFrame(){
   rafId=0
   if(dirtyLayout)measureStops()
   if(dots.hidden || maxScroll<4)return
   const h=dots.clientHeight
   if(!h)return

   targetScroll=Math.max(0,Math.min(maxScroll,window.scrollY))
   const instant=isDragging || motion.matches
   if(instant){
     smoothScroll=targetScroll
   }else{
     smoothScroll+=(targetScroll-smoothScroll)*0.22
     if(Math.abs(targetScroll-smoothScroll)<0.18)smoothScroll=targetScroll
   }

   const ratio=maxScroll>0?Math.max(0,Math.min(1,smoothScroll/maxScroll)):0
   const y=PAD+(h-PAD*2)*ratio
   const pct=Math.round(ratio*100)

   // Active section determination
   let active=0
   if(targetScroll>=maxScroll-2 && entries.length){
     active=entries.length-1
   }else if(targetScroll>1){
     for(let i=0;i<stops.length;i++){
       if(stops[i]<=targetScroll+4)active=i
     }
   }

   // Odometer + ARIA
   setOdometer(pct)
   marker.style.transform='translate3d(0,'+y.toFixed(2)+'px,0)'
   trackEl.setAttribute('aria-valuenow',String(pct))
   const activeName=entries[active]?.name||''
   trackEl.setAttribute('aria-valuetext',activeName?(pct+'% — '+activeName):(pct+'%'))

   // 101-tick moving scale
   const step=Math.max(11,(h-PAD*2)/18)
   scale.style.setProperty('--step',step.toFixed(2)+'px')
   const scaleOffset=y-ratio*100*step
   scale.style.transform='translate3d(0,'+scaleOffset.toFixed(2)+'px,0)'

   // Subtle magnetic expansion on ticks near hoverY
   let magMoving=false
   const allowMag=hoverActive && !isDragging && !motion.matches
   for(let n=0;n<=100;n++){
     const t=ticks[n]
     let targetMag=0
     if(allowMag){
       const tickY=scaleOffset+n*step
       const dist=Math.abs(tickY-hoverY)
       if(dist<46){
         targetMag=Math.exp(-(dist*dist)/(2*16*16))
       }
     }
     if(Math.abs(targetMag-t.mag)>0.004){
       t.mag+=(targetMag-t.mag)*0.32
       if(Math.abs(targetMag-t.mag)<=0.004)t.mag=targetMag
       else magMoving=true
       if(t.mag>0.005){
         const sx=1+t.mag*(t.major?0.45:0.85)
         t.el.style.setProperty('--sx',sx.toFixed(3))
         if(t.major)t.el.style.setProperty('--tx',(-t.mag*6.5).toFixed(2)+'px')
         t.el.classList.toggle('is-hot',t.mag>0.62)
       }else{
         t.el.style.removeProperty('--sx')
         if(t.major)t.el.style.removeProperty('--tx')
         t.el.classList.remove('is-hot')
       }
     }
   }

   if(hoverActive && !isDragging){
     hoverLine.style.transform='translate3d(0,'+hoverY.toFixed(1)+'px,0)'
   }

   placeSectionLabels(h,y,smoothScroll,active)

   if(Math.abs(targetScroll-smoothScroll)>=0.18 || magMoving){
     rafId=requestAnimationFrame(renderFrame)
   }
 }

 function requestTick(remeasure=false){
   if(remeasure)dirtyLayout=true
   if(!rafId)rafId=requestAnimationFrame(renderFrame)
 }

 // Build section buttons for the active view
 function buildSections(){
   const page=find('.view-section.active')
   if(!page)return
   const route=page.id.slice(5)
   const spec=groups[route]||[['HOME',null],['CONTACT','@footer']]
   const footerEl=find('.site-footer')
   const resolved=[]
   for(const [label,sel] of spec){
     const node=sel===null?page:(sel==='@footer'?footerEl:page.querySelector(sel))
     if(node)resolved.push([node,label])
   }

   dots.replaceChildren(trackEl,clip,hoverLine,marker)
   entries=resolved.map(([node,name],i)=>{
     const button=document.createElement('button')
     button.type='button'
     button.textContent=name
     button.addEventListener('click',e=>{
       e.stopPropagation()
       if(dirtyLayout)measureStops()
       window.scrollTo({top:entries[i].top??0,behavior:motion.matches?'instant':'smooth'})
     })
     button.addEventListener('keydown',e=>{
       if(e.key==='ArrowDown' || e.key==='ArrowUp'){
         e.preventDefault()
         const next=entries[(i+(e.key==='ArrowDown'?1:-1)+entries.length)%entries.length]
         next?.button.focus()
       }
     })
     dots.append(button)
     return {node,button,name,top:0}
   })
   smoothScroll=window.scrollY
   requestTick(true)
 }

 // Instantaneous pointer drag + click-to-scrub on ruler track
 function scrubToClientY(clientY){
   const rect=dots.getBoundingClientRect()
   const usable=Math.max(1,rect.height-PAD*2)
   const ratio=Math.max(0,Math.min(1,(clientY-rect.top-PAD)/usable))
   if(dirtyLayout)measureStops()
   const dest=ratio*maxScroll
   targetScroll=dest
   smoothScroll=dest
   window.scrollTo(0,dest)
   requestTick(false)
 }

 trackEl.addEventListener('pointerdown',e=>{
   if(e.button!==0 && e.pointerType==='mouse')return
   e.preventDefault()
   isDragging=true
   dots.classList.add('is-dragging')
   try{trackEl.setPointerCapture(e.pointerId)}catch(_){}
   scrubToClientY(e.clientY)
 })

 trackEl.addEventListener('pointermove',e=>{
   if(!isDragging)return
   e.preventDefault()
   scrubToClientY(e.clientY)
 })

 function endDrag(e){
   if(!isDragging)return
   isDragging=false
   dots.classList.remove('is-dragging')
   try{if(e?.pointerId!=null && trackEl.hasPointerCapture(e.pointerId))trackEl.releasePointerCapture(e.pointerId)}catch(_){}
   requestTick(false)
 }
 trackEl.addEventListener('pointerup',endDrag)
 trackEl.addEventListener('pointercancel',endDrag)
 trackEl.addEventListener('lostpointercapture',endDrag)

 // Keyboard navigation on ARIA scrollbar track
 trackEl.addEventListener('keydown',e=>{
   if(dirtyLayout)measureStops()
   if(maxScroll<=0)return
   let next=null
   if(e.key==='ArrowDown')next=window.scrollY+maxScroll*0.05
   else if(e.key==='ArrowUp')next=window.scrollY-maxScroll*0.05
   else if(e.key==='PageDown')next=window.scrollY+window.innerHeight*0.85
   else if(e.key==='PageUp')next=window.scrollY-window.innerHeight*0.85
   else if(e.key==='Home')next=0
   else if(e.key==='End')next=maxScroll
   if(next!==null){
     e.preventDefault()
     window.scrollTo({top:Math.max(0,Math.min(maxScroll,next)),behavior:motion.matches?'instant':'smooth'})
   }
 })

 // Magnetic tick hover tracking
 dots.addEventListener('pointermove',e=>{
   const rect=dots.getBoundingClientRect()
   hoverY=e.clientY-rect.top
   hoverActive=true
   requestTick(false)
 })
 dots.addEventListener('pointerleave',()=>{
   hoverActive=false
   requestTick(false)
 })

 // Event & layout observers (stops rAF when settled; recalculates when images/fonts/DOM resize)
 document.addEventListener('page-change',buildSections)
 window.addEventListener('scroll',()=>requestTick(false),{passive:true})
 window.addEventListener('resize',()=>requestTick(true),{passive:true})
 desktopMq.addEventListener('change',()=>requestTick(true))
 document.addEventListener('load',e=>{
   if(e.target && (e.target.tagName==='IMG' || e.target.tagName==='VIDEO'))requestTick(true)
 },true)
 document.addEventListener('loadedmetadata',()=>requestTick(true),true)
 document.fonts?.ready?.then(()=>requestTick(true))
 document.addEventListener('click',e=>{
   if(e.target.closest('.acc-trigger,.announce-close'))setTimeout(()=>requestTick(true),60)
 })

 const ro=new ResizeObserver(()=>requestTick(true))
 ro.observe(root)
 if(find('.site-frame'))ro.observe(find('.site-frame'))
 if(header)ro.observe(header)
 if(announce)ro.observe(announce)

 buildSections()
})()
