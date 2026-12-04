(() => {
 const form=document.querySelector('[data-demo-checkout]');if(!form)return;
 const tr=window.psT||(x=>x),methods=form.querySelector('[data-pay-methods]'),instructions=form.querySelector('[data-pay-instructions]'),next=form.querySelector('[data-pay-next]'),back=form.querySelector('[data-pay-back]'),confirm=form.querySelector('[data-pay-confirm]'),consent=form.querySelector('[data-pay-consent]'),status=form.querySelector('[data-pay-status]');
 instructions.hidden=true;next.hidden=false;back.hidden=false;confirm.disabled=true;const consentLabel=consent.closest('label'),failure=form.querySelector('[value="failed"]');let syncing=false;

 const notice=form.querySelector('[data-pay-sync]'),success=document.querySelector('[data-pay-success]'),successLink=document.querySelector('[data-pay-success-link]');
 let polling=null,redirect=null,request=null,complete=false,stopped=false;
 const sync=async()=>{
  if(syncing||stopped||complete||document.hidden)return;syncing=true;
  request=new AbortController();const timeout=setTimeout(()=>request.abort(),8000);
  try{
   const response=await fetch(form.dataset.paymentStatus,{credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'},signal:request.signal});if(!response.ok)throw Error('status');
   const data=await response.json();if(stopped)return;
   if(data.status==='simulated_paid'){
    const nextUrl=new URL(data.next,location.href);if(nextUrl.origin!==location.origin)throw Error('destination');
    complete=true;clearInterval(polling);const summaryStatus=document.querySelector('[data-pay-summary-status]');if(summaryStatus)summaryStatus.textContent=tr('Pembayaran demo berhasil');document.querySelector('[data-pay-step="3"]')?.classList.add('is-active');form.hidden=true;if(success){success.hidden=false;success.setAttribute('tabindex','-1');success.focus();}if(successLink)successLink.href=nextUrl.href;
    if(notice)notice.textContent=tr('Pembayaran demo berhasil');
    redirect=setTimeout(()=>location.assign(nextUrl.href),2200);
   }else if(notice){notice.textContent=tr(data.status==='failed'?'Simulasi sebelumnya gagal. Kamu bisa mencoba lagi.':'Menunggu pembayaran dari HP. Status akan diperbarui otomatis.');}
  }catch{if(!stopped&&notice)notice.textContent=tr('Status belum dapat diperbarui. Muat ulang halaman bila perlu.');}
  finally{clearTimeout(timeout);syncing=false;}
 };
 const begin=()=>{stopped=false;clearInterval(polling);if(complete){location.reload();return}polling=setInterval(sync,3000);sync();};
 form.querySelector('[data-pay-refresh]')?.addEventListener('click',sync);
 document.addEventListener('visibilitychange',sync);window.addEventListener('online',sync);
 window.addEventListener('pagehide',()=>{stopped=true;request?.abort();clearInterval(polling);clearTimeout(redirect);});
 window.addEventListener('pageshow',event=>{if(event.persisted)begin();});begin();

 next.addEventListener('click',()=>{const selected=form.querySelector('[name="method"]:checked');if(!selected)return;form.querySelector('[data-pay-method-title]').textContent=selected.parentElement.querySelector('span').textContent;form.querySelector('[data-pay-qr]').hidden=selected.value!=='qris';form.querySelector('[data-pay-wallet]').hidden=selected.value==='qris';const qr=selected.value==='qris';consentLabel.hidden=qr;confirm.hidden=qr;if(failure)failure.hidden=qr;methods.hidden=true;instructions.hidden=false;document.querySelector('[data-pay-step="2"]').classList.add('is-active');back.focus();});
 back.addEventListener('click',()=>{methods.hidden=false;instructions.hidden=true;document.querySelector('[data-pay-step="2"]').classList.remove('is-active');next.focus()});
 consent.addEventListener('change',()=>{confirm.disabled=!consent.checked});
 form.addEventListener('submit',event=>{if(event.submitter===confirm&&!consent.checked){event.preventDefault();status.textContent=tr('Centang persetujuan simulasi terlebih dahulu.');return}form.setAttribute('aria-busy','true');status.textContent=tr('Memproses simulasi…');});
 form.querySelector('[data-pay-copy]').addEventListener('click',async()=>{try{await navigator.clipboard.writeText(form.querySelector('[data-pay-code]').textContent);status.textContent=tr('Kode demo disalin. Jangan dipakai untuk transfer sungguhan.')}catch{status.textContent=tr('Salin kode demo yang tertera secara manual.')}});
})();
