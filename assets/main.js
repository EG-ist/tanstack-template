{
const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>[...r.querySelectorAll(s)];
const b=$('.burger'),n=$('.nav');
b?.addEventListener('click',()=>{const o=n.classList.toggle('open');b.setAttribute('aria-expanded',o)});
$$('.nav details').forEach(d=>d.addEventListener('toggle',()=>{if(d.open)$$('.nav details').forEach(x=>{if(x!==d)x.open=false})}));
document.addEventListener('click',e=>{if(!e.target.closest('.nav details'))$$('.nav details').forEach(x=>x.open=false)});
document.addEventListener('keydown',e=>{if(e.key==='Escape')$$('.nav details').forEach(x=>x.open=false)});
// pre-fill service and area from links such as /free-estimate/?service=roman-clay&area=hollywood
const q=new URLSearchParams(location.search);
for(const k of['service','area']){const s=$(`form.f [name=${k}]`),o=s&&[...s.options].find(o=>o.dataset.k===q.get(k));if(o)o.selected=true}
const day=$('input[type=date]');if(day){const t=new Date();t.setDate(t.getDate()+1);day.min=[t.getFullYear(),String(t.getMonth()+1).padStart(2,'0'),String(t.getDate()).padStart(2,'0')].join('-')}
// phone photos are resized in the browser so uploads stay quick
async function shrink(f){try{const i=await createImageBitmap(f,{imageOrientation:'from-image'}),k=Math.min(1,1600/Math.max(i.width,i.height)),c=document.createElement('canvas');c.width=i.width*k;c.height=i.height*k;c.getContext('2d').drawImage(i,0,0,c.width,c.height);const bl=await new Promise(r=>c.toBlob(r,'image/jpeg',.82));return bl?new File([bl],f.name.replace(/\.\w+$/,'')+'.jpg',{type:'image/jpeg'}):f}catch{return f}}
$$('form.f').forEach(form=>{
 const inp=$('input[type=file]',form),drop=$('.drop',form),box=$('.thumbs',form),msg=$('.msg',form),btn=$('button[type=submit]',form),MAX=8;let files=[];
 const say=(t,bad)=>{msg.textContent=t;msg.className='msg full'+(bad?' bad':'');msg.hidden=false;msg.scrollIntoView({block:'nearest'})};
 const draw=()=>{box.replaceChildren(...files.map((f,i)=>{const d=document.createElement('div'),m=document.createElement('img'),x=document.createElement('button');m.src=URL.createObjectURL(f);m.alt=f.name;m.onload=()=>URL.revokeObjectURL(m.src);x.type='button';x.textContent='×';x.setAttribute('aria-label','Remove '+f.name);x.onclick=()=>{files.splice(i,1);draw()};d.append(m,x);return d}))};
 const add=l=>{const im=[...l].filter(f=>/^image\//.test(f.type)||/\.(heic|heif)$/i.test(f.name));if(im.length<l.length)say('Only photos can be attached.',1);else msg.hidden=true;if(files.length+im.length>MAX)say(`You can attach up to ${MAX} photos.`,1);files=files.concat(im).slice(0,MAX);draw()};
 inp?.addEventListener('change',()=>{add(inp.files);inp.value=''});
 for(const e of['dragover','dragleave','drop'])drop?.addEventListener(e,v=>{v.preventDefault();drop.classList.toggle('on',e==='dragover');if(e==='drop')add(v.dataTransfer.files)});
 form.addEventListener('submit',async e=>{e.preventDefault();
  if(document.documentElement.dataset.preview){say('This is a preview, so nothing was sent. On the live site this goes to your email.');return}
  const label=btn.textContent;btn.disabled=true;btn.textContent='Sending…';
  try{const d=new FormData(form);d.delete('photos[]');for(const f of files)d.append('photos[]',await shrink(f));
   const r=await fetch(form.action,{method:'POST',body:d,headers:{Accept:'application/json'}}),j=await r.json();
   if(!j.ok)throw Error(j.error);location.href='/thank-you/'}
  catch(err){say((err.message&&!/JSON|fetch|token/i.test(err.message)?err.message:'Your request did not go through. Check your connection and try again')+' You can also call or text 844 272 4685.',1);btn.disabled=false;btn.textContent=label}
 });
});
}
