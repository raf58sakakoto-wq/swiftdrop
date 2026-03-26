// SwiftDrop JS
document.addEventListener('DOMContentLoaded',()=>{
  // OTP
  document.querySelectorAll('.otp-d').forEach((inp,i,all)=>{
    inp.addEventListener('input',()=>{
      inp.value=inp.value.replace(/\D/,'');
      inp.value?inp.classList.add('filled'):inp.classList.remove('filled');
      if(inp.value&&i<all.length-1)all[i+1].focus();
    });
    inp.addEventListener('keydown',e=>{if(e.key==='Backspace'&&!inp.value&&i>0){all[i-1].focus();all[i-1].classList.remove('filled');}});
  });

  // Toggle password
  document.querySelectorAll('.tpw').forEach(btn=>{
    btn.addEventListener('click',()=>{
      const inp=btn.closest('.iw').querySelector('.sd-input');
      if(!inp)return;
      const is=inp.type==='password';
      inp.type=is?'text':'password';
      btn.querySelector('i').className=is?'bi bi-eye-slash':'bi bi-eye';
    });
  });

  // File upload preview
  document.querySelectorAll('[data-upzone]').forEach(zone=>{
    const fid=zone.dataset.upzone;
    const finp=document.getElementById(fid);
    if(!finp)return;
    zone.addEventListener('click',()=>finp.click());
    finp.addEventListener('change',()=>{
      const f=finp.files[0];if(!f)return;
      const nm=zone.querySelector('.fname');
      if(nm)nm.textContent=f.name;
      const prev=zone.dataset.preview?document.querySelector(zone.dataset.preview):null;
      if(!prev)return;
      const r=new FileReader();
      r.onload=ev=>{if(prev.tagName==='IMG')prev.src=ev.target.result;else{prev.innerHTML='';const img=document.createElement('img');img.src=ev.target.result;img.style.cssText='width:100%;height:100%;object-fit:cover;';prev.appendChild(img);}};
      r.readAsDataURL(f);
    });
  });

  // Tel format béninois — 10 chiffres, commence par 01, pas d'espace
  document.querySelectorAll('[data-tel]').forEach(inp=>{
    inp.addEventListener('input',()=>{
      let v=inp.value.replace(/\D/g,'').slice(0,10);
      inp.value=v;
    });
    inp.setAttribute('maxlength','10');
    inp.setAttribute('inputmode','numeric');
  });

  // Alert close
  document.querySelectorAll('.sd-alert .btn-close').forEach(b=>b.addEventListener('click',()=>b.closest('.sd-alert').remove()));
});

function toggleMenu(){
  const m=document.getElementById('mobileMenu');
  m&&m.classList.toggle('open');
}