(() => {
 const root=document.querySelector('[data-demo-timer]');if(!root)return;
 const clock=root.querySelector('[data-rs-clock]'),start=root.querySelector('[data-demo-start]'),status=root.querySelector('[data-demo-status]'),tr=window.psT||(s=>s);
 let deadline=0,endsAt=null,ticker=null;
 const render=()=>{const left=Math.max(0,Math.ceil((deadline-performance.now())/1000));clock.textContent='00:00:'+String(left).padStart(2,'0');root.dispatchEvent(new CustomEvent('rental:timer',{detail:{status:'playing',remaining:left,running:left>0,endsAt}}));if(left===0){clearInterval(ticker);ticker=null;start.disabled=false;start.textContent=tr('Ulangi demo 10 detik');status.textContent=tr('Demo selesai. Kamu bisa mencoba lagi.')}};
 start.addEventListener('click',()=>{if(ticker!==null)return;deadline=performance.now()+10000;endsAt=new Date(Date.now()+10000).toISOString();start.disabled=true;status.textContent=tr('Demo sedang berjalan. Tunggu sampai hitung mundur selesai.');render();ticker=setInterval(render,250)});
 document.addEventListener('visibilitychange',()=>{if(ticker!==null&&!document.hidden)render()});
 window.addEventListener('pagehide',()=>{clearInterval(ticker);ticker=null});
})();
