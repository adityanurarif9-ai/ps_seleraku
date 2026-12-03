(() => {
 const root=document.querySelector('#rs-live-rental');if(!root||root.dataset.alertOwner!=='true')return;
 const test=root.querySelector('[data-alarm-test]'),status=root.querySelector('[data-alarm-status]'),dialog=document.querySelector('#rs-timeup-dialog');if(!dialog||!status)return;
 const tr=window.psT||(v=>v);let context=null,enabled=false,repeat=null,voiceTimer=null,alarm=false,activeKey=null;const oscillators=new Set(),seen=new Set();
 const sound=()=>{if(!enabled||!context||context.state!=='running')return;[880,660,880,660,880,660].forEach((hz,i)=>{const o=context.createOscillator(),g=context.createGain(),t=context.currentTime+i*.22;o.type='square';o.frequency.value=hz;g.gain.setValueAtTime(0,t);g.gain.linearRampToValueAtTime(.38,t+.012);g.gain.exponentialRampToValueAtTime(.001,t+.16);o.connect(g);g.connect(context.destination);oscillators.add(o);o.onended=()=>{oscillators.delete(o);o.disconnect();g.disconnect()};o.start(t);o.stop(t+.19)});
  clearTimeout(voiceTimer);voiceTimer=setTimeout(()=>{if(!enabled||!alarm||!('speechSynthesis'in window))return;window.speechSynthesis.cancel();const speech=new SpeechSynthesisUtterance(tr('Waktu bermainmu habis.'));speech.lang=document.documentElement.lang==='en'?'en-US':'id-ID';speech.volume=1;speech.rate=.95;window.speechSynthesis.speak(speech)},1450);
 };
 const stop=(acknowledge=false)=>{if(acknowledge&&activeKey){try{sessionStorage.setItem(activeKey,'1')}catch{}}alarm=false;clearInterval(repeat);repeat=null;clearTimeout(voiceTimer);oscillators.forEach(o=>{try{o.stop()}catch{}});window.speechSynthesis?.cancel();if(dialog.open)dialog.close()};
 const repeatAlarm=()=>{clearInterval(repeat);sound();repeat=setInterval(()=>{if(!alarm){clearInterval(repeat);return}sound()},5000)};
 const unlock=async()=>{
  try{const Audio=window.AudioContext||window.webkitAudioContext;if(!Audio)throw new Error('audio');context=context||new Audio();if(context.state!=='running')await context.resume();enabled=context.state==='running';status.textContent=enabled?tr('Alarm siap otomatis. Waktu tetap dipantau server dan admin.'):tr('Browser menunggu interaksi untuk suara. Klik atau sentuh halaman; waktu tetap dipantau admin.');if(enabled&&alarm&&!repeat)repeatAlarm();return enabled}
  catch{status.textContent=tr('Suara dibatasi browser. Peringatan waktu habis tetap tampil dan tercatat di admin.');return false}
 };
 // Browser audio must follow its autoplay policy; normal interaction unlocks it.
 document.addEventListener('pointerdown',unlock,{capture:true});document.addEventListener('keydown',unlock,{capture:true});
 document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='visible')unlock()});
 test?.addEventListener('click',async()=>{if(await unlock())sound()});
 dialog.querySelectorAll('[data-alarm-stop]').forEach(b=>b.addEventListener('click',()=>stop(true)));dialog.addEventListener('cancel',e=>{e.preventDefault();stop(true)});
 root.addEventListener('rental:timer',async event=>{
  const d=event.detail;if(d.status!=='playing'){if(alarm)stop();return}if(!d.endsAt)return;
  if(d.remaining>0){if(alarm)stop();return}
  const key='ps-timeup:'+root.dataset.reservationId+':'+d.endsAt;
  if(seen.has(key))return;seen.add(key);activeKey=key;
  try{if(sessionStorage.getItem(key))return}catch{}
  alarm=true;if(!dialog.open)dialog.showModal();if(enabled)repeatAlarm();else unlock();
  if('Notification'in window&&Notification.permission==='granted'){try{const registration=await navigator.serviceWorker?.getRegistration();if(registration)await registration.showNotification(tr('Waktu bermainmu habis.'),{body:tr('Hubungi pengelola untuk menyelesaikan sesi atau menanyakan tambahan waktu.'),icon:'/icons/brand-v2-192.png',tag:key,requireInteraction:true});else new Notification(tr('Waktu bermainmu habis.'),{tag:key})}catch{}}
 });
 window.addEventListener('pagehide',()=>{stop();context?.close?.()});
 unlock();
})();
