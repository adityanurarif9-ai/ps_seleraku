(() => {
 const tr=window.psT||((text)=>text);
 const root=document.querySelector('[data-admin-session-watch]');if(!root)return;
 const list=root.querySelector('[data-admin-expired-list]'),empty=root.querySelector('[data-admin-expired-empty]'),connection=root.querySelector('[data-admin-watch-status]'),description=document.querySelector('[data-admin-timeup-description]');
 const announced=new Set();let busy=false,stopped=false;const controller=new AbortController();
 const poll=async()=>{
  if(busy||stopped)return;busy=true;
  try{
   const response=await fetch(root.dataset.adminSessionWatch,{credentials:'same-origin',headers:{Accept:'application/json'},cache:'no-store',signal:controller.signal});if(!response.ok)throw new Error('status');const data=await response.json();if(stopped)return;
   const sessions=data.sessions||[];list.replaceChildren();empty.hidden=sessions.length>0;
   sessions.forEach(s=>{const item=document.createElement('li');item.textContent=s.customer+' · '+s.console+' · Unit '+String(s.unit||'-').padStart(2,'0')+' — '+tr('Waktu habis');list.appendChild(item)});
   connection.textContent=tr('Terhubung ke waktu server. Pembaruan otomatis setiap 5 detik.');
   const fresh=sessions.filter(s=>!announced.has(s.key));
   if(fresh.length){fresh.forEach(s=>announced.add(s.key));description.textContent=fresh.map(s=>s.customer+' ('+s.console+')').join(', ')+'. '+tr('Selesaikan sesi atau setujui tambahan waktu melalui admin.');root.dispatchEvent(new CustomEvent('rental:timer',{detail:{status:'playing',remaining:0,endsAt:fresh.map(s=>s.key).sort().join('|')}}))}
   if(!sessions.length)root.dispatchEvent(new CustomEvent('rental:timer',{detail:{status:'completed',remaining:0}}));
  }catch(e){if(e.name!=='AbortError')connection.textContent=tr('Koneksi pemantauan terputus. Waktu server tetap berjalan; muat ulang bila belum pulih.')}finally{busy=false}
 };
 const interval=setInterval(poll,5000);window.addEventListener('pagehide',()=>{stopped=true;clearInterval(interval);controller.abort()});poll();
})();
